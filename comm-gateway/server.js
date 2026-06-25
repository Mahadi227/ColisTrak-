/**
 * ColisTrak UCC WebSocket gateway — Phase 2 signaling relay
 */
const http = require('http');
const crypto = require('crypto');
const { WebSocketServer } = require('ws');

const PORT = process.env.COMM_WS_PORT || 8090;
const JWT_SECRET = process.env.JWT_SECRET || 'insecure-dev-secret';

function base64UrlDecode(str) {
  str = str.replace(/-/g, '+').replace(/_/g, '/');
  while (str.length % 4) str += '=';
  return Buffer.from(str, 'base64');
}

function verifyToken(token) {
  try {
    const parts = token.split('.');
    if (parts.length !== 3) return null;
    const [h, p, s] = parts;
    const expected = crypto
      .createHmac('sha256', JWT_SECRET)
      .update(`${h}.${p}`)
      .digest('base64')
      .replace(/\+/g, '-')
      .replace(/\//g, '_')
      .replace(/=+$/, '');
    if (expected !== s) return null;
    const payload = JSON.parse(base64UrlDecode(p).toString('utf8'));
    if (payload.exp && payload.exp < Math.floor(Date.now() / 1000)) return null;
    if (payload.type !== 'ws') return null;
    return payload;
  } catch (e) {
    return null;
  }
}

const server = http.createServer((req, res) => {
  res.writeHead(200, { 'Content-Type': 'text/plain' });
  res.end('ColisTrak comm-gateway OK\n');
});

const wss = new WebSocketServer({ server });
const clients = new Map();

function deliverToUser(userId, envelope) {
  const uid = String(userId);
  for (const [ws, ownerId] of clients) {
    if (ownerId === uid && ws.readyState === 1) {
      ws.send(JSON.stringify(envelope));
    }
  }
}

function deliverToCall(callUuid, envelope, exceptWs) {
  const channel = 'call:' + callUuid;
  for (const [ws] of clients) {
    if (ws === exceptWs || ws.readyState !== 1) continue;
    if (ws.subscriptions && ws.subscriptions.has(channel)) {
      ws.send(JSON.stringify(envelope));
    }
  }
}

function deliverToConference(roomUuid, envelope, exceptWs) {
  const channel = 'conference:' + roomUuid;
  for (const [ws] of clients) {
    if (ws === exceptWs || ws.readyState !== 1) continue;
    if (ws.subscriptions && ws.subscriptions.has(channel)) {
      ws.send(JSON.stringify(envelope));
    }
  }
}

wss.on('connection', (ws, req) => {
  const url = new URL(req.url, `http://${req.headers.host}`);
  const token = url.searchParams.get('token');
  const payload = verifyToken(token || '');
  if (!payload || !payload.sub) {
    ws.close(4001, 'unauthorized');
    return;
  }

  const userId = String(payload.sub);
  clients.set(ws, userId);
  ws.subscriptions = ws.subscriptions || new Set();
  ws.subscriptions.add('user:' + userId);

  ws.send(JSON.stringify({ v: 1, type: 'connected', payload: { user_id: userId } }));

  ws.on('message', (raw) => {
    let msg;
    try {
      msg = JSON.parse(raw.toString());
    } catch (e) {
      return;
    }

    if (msg.type === 'ping') {
      ws.send(JSON.stringify({ v: 1, type: 'pong' }));
      return;
    }

    if (msg.type === 'subscribe' && msg.channel) {
      ws.subscriptions.add(msg.channel);
      return;
    }

    if (msg.type === 'call.signal') {
      const envelope = {
        v: 1,
        type: 'call.signal',
        signal: msg.signal,
        call_id: msg.call_id,
        call_uuid: msg.call_uuid,
        from_user: userId,
        payload: msg.payload || {},
      };

      if (msg.to_user) {
        deliverToUser(msg.to_user, envelope);
      }
      if (msg.call_uuid) {
        deliverToCall(msg.call_uuid, envelope, ws);
      }
      return;
    }

    if (msg.type === 'conference.signal') {
      const envelope = {
        v: 1,
        type: 'conference.signal',
        signal: msg.signal,
        room_uuid: msg.room_uuid,
        from_user: userId,
        payload: msg.payload || {},
      };

      if (msg.to_user) {
        deliverToUser(msg.to_user, envelope);
      }
      if (msg.room_uuid) {
        deliverToConference(msg.room_uuid, envelope, ws);
      }
      return;
    }

    if (msg.type === 'message.notify' && msg.to_user) {
      deliverToUser(msg.to_user, {
        v: 1,
        type: 'message.new',
        payload: msg.payload || {},
      });
    }
  });

  ws.on('close', () => clients.delete(ws));
});

server.listen(PORT, () => {
  console.log(`ColisTrak comm-gateway listening on :${PORT}`);
});

module.exports = { deliverToUser, deliverToCall, deliverToConference };
