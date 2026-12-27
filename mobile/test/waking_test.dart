import 'dart:async';

import 'package:craft_library/store.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;

void main() {
  Future<int> attempt(
    List<Object> errors, {
    bool wanted = true,
    Duration limit = const Duration(seconds: 5),
    void Function()? onWait,
  }) {
    var calls = 0;
    return untilAwake(
      () async {
        calls++;
        if (calls <= errors.length) throw errors[calls - 1];
        return calls;
      },
      wanted: () => wanted,
      onWait: onWait ?? () {},
      limit: limit,
      pause: Duration.zero,
    );
  }

  test('waits for a sleeping server', () async {
    var waits = 0;
    final calls = await attempt([
      TimeoutException('slow'),
      Failure(502, 'gateway'),
      Failure(503, 'starting'),
      const FormatException('web page'),
      http.ClientException('closed'),
    ], onWait: () => waits++);
    expect(calls, 6);
    expect(waits, 5);
  });

  test('reports other errors at once and gives up at the limit', () async {
    await expectLater(
      attempt([Failure(429, 'limit')]),
      throwsA(isA<Failure>()),
    );
    await expectLater(attempt([Exception('no internet')]), throwsException);
    await expectLater(
      attempt([Failure(503, 'starting')], limit: Duration.zero),
      throwsA(isA<Failure>()),
    );
    await expectLater(
      attempt([Failure(503, 'starting')], wanted: false),
      throwsA(isA<Failure>()),
    );
  });
}
