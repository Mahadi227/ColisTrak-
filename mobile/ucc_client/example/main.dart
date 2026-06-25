// Example usage — wire into your Flutter app entry point.
//
// final client = UccApiClient(baseUrl: 'https://your-server/colistrak/public');
// await client.login('agent@example.com', 'password');
// final boot = await client.mobileBootstrap();
// print(boot['data']?['capabilities']);

import 'package:colistrak_ucc_client/ucc_api_client.dart';

Future<void> main() async {
  const baseUrl = String.fromEnvironment(
    'COLISTRAK_URL',
    defaultValue: 'http://localhost/dashboard/workstation/ColisTrak/public',
  );

  final client = UccApiClient(baseUrl: baseUrl);
  final login = await client.login('user@example.com', 'secret');
  if (login['success'] != true) {
    // ignore: avoid_print
    print('Login failed: ${login['error']}');
    return;
  }

  final boot = await client.mobileBootstrap();
  // ignore: avoid_print
  print('Capabilities: ${boot['data']?['capabilities']}');

  final threads = await client.threads();
  // ignore: avoid_print
  print('Threads: ${(threads['data'] as List?)?.length ?? 0}');

  client.dispose();
}
