import 'dart:convert';

import 'package:craft_library/payments.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

void main() {
  testWidgets('guide reader offers a retry and renders each page once', (
    tester,
  ) async {
    const channel = MethodChannel('studio/pdf');
    final pixel = base64Decode(
      'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk'
      '+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
    );
    final pages = <int>[];
    final messenger = tester.binding.defaultBinaryMessenger;
    messenger.setMockMethodCallHandler(channel, (call) async {
      pages.add(call.arguments['page'] as int);
      if (pages.length == 1) throw PlatformException(code: 'pdf');
      return {'count': 2, 'bytes': pixel};
    });
    addTearDown(() => messenger.setMockMethodCallHandler(channel, null));
    await tester.pumpWidget(const MaterialApp(home: Reader('fixture.pdf')));
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('Retry'));
    await tester.pumpAndSettle();
    expect(find.text('1 / 2'), findsOneWidget);
    await tester.tap(find.text('Next'));
    await tester.pumpAndSettle();
    expect(find.text('2 / 2'), findsOneWidget);
    expect(pages, [0, 0, 1]);
    expect(tester.takeException(), isNull);
  });
}
