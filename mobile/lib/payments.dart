import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:in_app_purchase/in_app_purchase.dart';

import 'main.dart';
import 'store.dart';

class Payments {
  final VoidCallback refresh;
  StreamSubscription? subscription;
  final bool enabled;
  final Store accountStore;
  final Future<void> Function(PurchaseDetails)? complete;
  final Future<void> Function(String)? restoreStore;
  Payments(
    this.refresh, {
    Store? account,
    Stream<List<PurchaseDetails>>? stream,
    this.complete,
    this.restoreStore,
    this.enabled = const bool.fromEnvironment('PLAY'),
  }) : accountStore = account ?? store {
    if (enabled) {
      subscription = (stream ?? InAppPurchase.instance.purchaseStream).listen(
        (events) => guarded(() => handle(events)),
        onError: notify,
      );
    }
  }
  void dispose() => subscription?.cancel();
  final confirmed = <String>{};
  void clearSession() {
    pending.clear();
    confirmed.clear();
  }

  Future<void> queue = Future.value();
  final pending = <String, PurchaseDetails>{};
  Future<void> handle(List<PurchaseDetails> events) {
    queue = queue.then((_) async {
      for (final p in events) {
        if (accountStore.session == null) {
          notify('Sign in and restore purchases.');
          continue;
        }
        final user = accountStore.uid;
        final key =
            '$user/${p.productID}/${p.verificationData.serverVerificationData}';
        try {
          final status = await processPurchase(
            p,
            (client) async {
              if (user != accountStore.uid) {
                throw Failure(401, 'Account changed.');
              }
              final receipt = await accountStore.request('verify', 'POST', {
                'sku': p.productID,
                'token': p.verificationData.serverVerificationData,
                'client_completion': client && !confirmed.contains(key),
                'client_completed':
                    confirmed.contains(key) ||
                    (!client && p.pendingCompletePurchase),
              });
              if (user != accountStore.uid) {
                throw Failure(401, 'Account changed.');
              }
              return receipt['state'];
            },
            () async {
              if (user != accountStore.uid || confirmed.contains(key)) {
                throw Failure(409, 'Restore to check purchase status.');
              }
              await (complete ?? InAppPurchase.instance.completePurchase)(p);
              if (user == accountStore.uid) confirmed.add(key);
            },
          );
          if (status == 'active' || status == 'revoked') {
            await accountStore.refreshHistory();
            refresh();
          }
          pending.remove(key);
          notify(
            status == 'active'
                ? 'Guide available in My projects.'
                : 'Purchase status · $status',
          );
        } catch (_) {
          if (user == accountStore.uid) pending[key] = p;
          notify('Unable to verify. Use Restore in My projects to retry.');
        }
      }
    });
    return queue;
  }

  Future<void> buy(BuildContext context, String sku) async {
    if (accountStore.session == null) {
      notify('Sign in under Profile first.');
      return;
    }
    final owner = accountStore.uid;
    if (!enabled) return;
    final api = InAppPurchase.instance;
    if (!await api.isAvailable()) throw Failure(0, 'Google Play unavailable.');
    final result = await api.queryProductDetails({sku});
    if (result.productDetails.isEmpty) {
      throw Failure(0, 'This guide is unavailable for purchase.');
    }
    final item = result.productDetails.single;
    if (!context.mounted || item.id != sku || owner != accountStore.uid) return;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(item.title),
        content: Text(
          '${item.description}\n\nOne-time purchase · ${item.price}',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Continue to Google Play'),
          ),
        ],
      ),
    );
    if (ok == true &&
        owner == accountStore.uid &&
        !await api.buyNonConsumable(
          purchaseParam: PurchaseParam(
            productDetails: item,
            applicationUserName: accountStore.session!['account'],
          ),
        )) {
      notify('Cannot start purchase.');
    }
  }

  Future<void> restore() async {
    await handle(
      pending.entries
          .where((e) => e.key.startsWith('${accountStore.uid}/'))
          .map((e) => e.value)
          .toList(),
    );
    final binding = accountStore.session?['account'];
    if (binding == null) throw Failure(401, 'Please sign in.');
    if (restoreStore != null) {
      await restoreStore!(binding);
    } else {
      await InAppPurchase.instance.restorePurchases(
        applicationUserName: binding,
      );
    }
    await accountStore.refreshHistory();
    refresh();
  }
}

Future<void> readPdf(BuildContext context, int id) async {
  final file = await store.guide(id);
  if (context.mounted) {
    await Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => Reader(file.path)),
    );
  }
}

class Reader extends StatefulWidget {
  final String path;
  const Reader(this.path, {super.key});
  @override
  State<Reader> createState() => _ReaderState();
}

class _ReaderState extends State<Reader> {
  static const channel = MethodChannel('studio/pdf');
  int page = 0;
  late Future<Map<String, dynamic>?> image;

  @override
  void initState() {
    super.initState();
    image = render();
  }

  Future<Map<String, dynamic>?> render() =>
      channel.invokeMapMethod('render', {'path': widget.path, 'page': page});

  /// Render once per page, however often Flutter rebuilds this screen.
  void show(int next) {
    setState(() {
      page = next;
      image = render();
    });
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text('Page ${page + 1}')),
    body: FutureBuilder(
      future: image,
      builder: (ctx, s) {
        if (s.connectionState != ConnectionState.done) {
          return const Center(child: CircularProgressIndicator());
        }
        if (s.hasError || s.data == null) {
          return Center(
            child: OutlinedButton(
              onPressed: () => show(page),
              child: const Text('This page could not be opened · Retry'),
            ),
          );
        }
        return SafeArea(
          child: Column(
            children: [
              Expanded(
                child: Center(
                  child: InteractiveViewer(
                    key: ValueKey(page),
                    maxScale: 6,
                    child: Image.memory(
                      s.data!['bytes'],
                      semanticLabel: 'Guide page ${page + 1}',
                    ),
                  ),
                ),
              ),
              Wrap(
                alignment: WrapAlignment.spaceEvenly,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  TextButton(
                    onPressed: page == 0 ? null : () => show(page - 1),
                    child: const Text('Previous'),
                  ),
                  Text('${page + 1} / ${s.data!['count']}'),
                  TextButton(
                    onPressed: page + 1 >= s.data!['count']
                        ? null
                        : () => show(page + 1),
                    child: const Text('Next'),
                  ),
                ],
              ),
            ],
          ),
        );
      },
    ),
  );
}

Future<String> processPurchase(
  PurchaseDetails item,
  Future<String> Function(bool) verify,
  Future<void> Function() complete,
) async {
  if (item.status != PurchaseStatus.purchased &&
      item.status != PurchaseStatus.restored) {
    return item.status.name;
  }
  final status = await verify(item.pendingCompletePurchase);
  if (status != 'requires_completion') return status;
  if (!item.pendingCompletePurchase) {
    throw StateError('Unexpected completion state');
  }
  await complete();
  return verify(false);
}
