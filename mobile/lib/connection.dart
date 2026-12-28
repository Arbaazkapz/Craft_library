import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:math';

import 'package:http/http.dart' as http;

typedef J = Map<String, dynamic>;

class Failure implements Exception {
  final int code;
  final String message;

  /// A short reason, such as database_unavailable. Never contains an address.
  final String? reason;
  Failure(this.code, this.message, [this.reason]);
  @override
  String toString() => message;
}

/// What went wrong, in words for the person using the app.
enum Trouble {
  offline("You're offline. Check your internet connection."),
  insecure(
    'A secure connection could not be made. Check your network and the date on your phone.',
  ),
  slow('The library is taking too long to answer. Please try again shortly.'),
  starting('The server is starting. Please try again shortly.'),
  signIn('Please sign in again.'),
  denied('You do not have access to this.'),
  missing('This is no longer available.'),
  busy('Too many requests. Please wait a minute and try again.'),
  down('The library is temporarily unavailable. Please try again later.'),
  garbled('The library sent an unexpected answer. Please try again later.');

  const Trouble(this.message);
  final String message;

  static Trouble of(Object error) {
    if (error is TimeoutException) return slow;
    if (error is SocketException) {
      // 111 means the network works but nothing is listening.
      return error.osError?.errorCode == 111 ? down : offline;
    }
    if (error is TlsException) return insecure;
    if (error is http.ClientException) return starting;
    if (error is FormatException) return garbled;
    if (error is! Failure || error.reason != null) return down;
    return switch (error.code) {
      401 => signIn,
      403 => denied,
      404 || 410 => missing,
      429 => busy,
      502 || 503 || 504 => starting,
      _ => down,
    };
  }
}

/// False for problems on the phone itself, such as full storage.
bool fromConnection(Object error) =>
    error is Failure ||
    error is TimeoutException ||
    error is SocketException ||
    error is TlsException ||
    error is http.ClientException ||
    error is FormatException;

/// For the catalogue as a whole, a missing page means the server is not there.
String libraryMessage(Object error) => switch (Trouble.of(error)) {
  Trouble.missing || Trouble.denied || Trouble.signIn => Trouble.down.message,
  final other => other.message,
};

/// Lets support tell causes apart without showing a server address.
String supportCode(Object error) {
  if (error is Failure) return error.reason ?? 'http-${error.code}';
  return Trouble.of(error).name;
}

/// Reads the reason from an error answer. The library always answers in JSON.
/// A plain 404 therefore came from the hosting company, not from the library.
String? refusal(int status, List<int> body) {
  try {
    final data = jsonDecode(utf8.decode(body));
    if (data is Map) return data['code'] is String ? data['code'] : null;
  } on FormatException {
    // Handled below.
  }
  return status == 404 ? 'no_server' : null;
}

/// A sleeping test server answers late, drops the connection or sends a web
/// page or gateway error while it wakes. No internet is a SocketException.
bool waking(Object error) =>
    error is TimeoutException ||
    error is FormatException ||
    (error is http.ClientException && error is! SocketException) ||
    (error is Failure && const [502, 503, 504].contains(error.code));

/// Repeats [action] with growing pauses while the server wakes up. Other
/// errors, such as no internet connection, are reported at once. Use it only
/// for reading. Repeating a purchase or a save could apply it twice.
Future<T> untilAwake<T>(
  Future<T> Function() action, {
  required bool Function() wanted,
  required void Function() onWait,
  Duration limit = const Duration(seconds: 120),
  Duration pause = const Duration(seconds: 1),
  Duration longest = const Duration(seconds: 15),
}) async {
  final clock = Stopwatch()..start();
  var next = pause;
  while (true) {
    try {
      return await action();
    } catch (error) {
      if (!waking(error) || !wanted() || clock.elapsed >= limit) rethrow;
      onWait();
      // The random part stops many phones from retrying at the same moment.
      await Future<void>.delayed(next + next * (Random().nextDouble() / 4));
      next = next * 2 < longest ? next * 2 : longest;
    }
  }
}

/// A copy of public catalogue data kept on this device.
class Saved {
  final J data;
  final DateTime at;
  const Saved(this.data, this.at);
}

/// Applies the Explore filters to saved projects while there is no connection.
List matching(
  List items, {
  String? category,
  String? section,
  String? level,
  String? minutes,
  String text = '',
}) => items
    .where(
      (v) =>
          (category == null || '${v['category_id']}' == category) &&
          (section == null || '${v['subcategory_id']}' == section) &&
          (level == null || v['difficulty'] == level) &&
          (minutes == null || (v['minutes'] ?? 0) <= int.parse(minutes)) &&
          '${v['title']} ${v['description']}'.toLowerCase().contains(
            text.trim().toLowerCase(),
          ),
    )
    .toList();

String dayOf(DateTime at) {
  const months = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
  ];
  return '${at.day} ${months[at.month - 1]}';
}
