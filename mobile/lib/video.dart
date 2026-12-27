import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:video_player/video_player.dart';
import 'package:webview_flutter/webview_flutter.dart';

import 'main.dart';
import 'store.dart';

enum Presentation { native, embedded, link, processing }

bool providerOrigin(String kind, String url) {
  final uri = Uri.tryParse(url);
  if (uri == null ||
      uri.scheme != 'https' ||
      uri.userInfo.isNotEmpty ||
      uri.hasPort ||
      url.contains(String.fromCharCode(92))) {
    return false;
  }
  return switch (kind) {
    'youtube' => uri.host == 'www.youtube.com',
    'instagram' => uri.host == 'www.instagram.com',
    _ => false,
  };
}

bool watchAddress(String url, int version, int media) =>
    url == '${Uri.parse(endpoint).origin}/watch/$version?media=$media';

Presentation presentation(J asset) {
  if (asset['status'] != 'ready') return Presentation.processing;
  if (asset['kind'] == 'video') return Presentation.native;
  if (['youtube', 'instagram'].contains(asset['kind']) &&
      asset['embed_status'] == 'allowed' &&
      asset['watch'] is String &&
      (asset['watch'] as String).startsWith(Uri.parse(endpoint).origin) &&
      RegExp(r'^/watch/[1-9][0-9]*[?]media=[1-9][0-9]*$').hasMatch(
        (asset['watch'] as String).substring(Uri.parse(endpoint).origin.length),
      )) {
    return Presentation.embedded;
  }
  return Presentation.link;
}

class Watch extends StatefulWidget {
  final int version, id;
  const Watch(this.version, this.id, {super.key});
  @override
  State<Watch> createState() => _WatchState();
}

class _WatchState extends State<Watch> with WidgetsBindingObserver {
  VideoPlayerController? player;
  WebViewController? web;
  J? asset;
  bool failed = false, loading = true;
  int attempt = 0;
  Timer? timeout;
  bool paused = false;
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    load();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState s) {
    if (s == AppLifecycleState.paused) {
      paused = true;
      timeout?.cancel();
      player?.pause();
      if (web != null || loading) {
        attempt++;
        loading = false;
        web = null;
        failed = true;
        refresh();
      }
    } else if (s == AppLifecycleState.resumed && paused) {
      paused = false;
      if (failed) load();
    }
  }

  void refresh() {
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    attempt++;
    timeout?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    player?.dispose();
    super.dispose();
  }

  Future<void> load() async {
    final current = ++attempt;
    timeout?.cancel();
    asset = null;
    player?.dispose();
    player = null;
    web = null;
    failed = false;
    loading = true;
    refresh();
    try {
      final v = await store.request('projects/${widget.version}');
      if (current != attempt) return;
      final J a = v['assets'].firstWhere((x) => x['id'] == widget.id);
      asset = a;
      refresh();
      switch (presentation(a)) {
        case Presentation.native:
          final c = VideoPlayerController.networkUrl(Uri.parse(a['url']));
          player = c;
          c.addListener(() {
            if (current == attempt) {
              if (c.value.hasError) failed = true;
              refresh();
            }
          });
          await c.initialize().timeout(const Duration(seconds: 25));
        case Presentation.embedded:
          if (!watchAddress(a['watch'], widget.version, widget.id)) {
            throw Failure(403, 'Invalid video link');
          }
          final watch = Uri.parse(a['watch']);
          final w = WebViewController();
          await w.setJavaScriptMode(JavaScriptMode.unrestricted);
          await w.setNavigationDelegate(
            NavigationDelegate(
              onNavigationRequest: (r) {
                if (current != attempt) return NavigationDecision.prevent;
                final provider = providerOrigin(a['kind'], r.url);
                if (r.isMainFrame ? r.url == watch.toString() : provider) {
                  return NavigationDecision.navigate;
                }
                if (r.isMainFrame && provider) {
                  guarded(() => openLink(r.url));
                }
                return NavigationDecision.prevent;
              },
              onPageFinished: (url) {
                if (current == attempt && url == watch.toString()) {
                  timeout?.cancel();
                }
              },
              onWebResourceError: (e) {
                if (e.isForMainFrame == true && current == attempt) {
                  failed = true;
                  refresh();
                }
              },
            ),
          );
          if (current != attempt) return;
          web = w;
          timeout = Timer(const Duration(seconds: 25), () {
            if (current == attempt) {
              failed = true;
              refresh();
            }
          });
          await w.loadRequest(watch);
        default:
          break;
      }
    } catch (_) {
      if (current == attempt) failed = true;
    } finally {
      if (current == attempt) {
        loading = false;
        refresh();
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final a = asset, c = player;
    return Scaffold(
      appBar: AppBar(title: const Text('Watch')),
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, box) => SingleChildScrollView(
            child: Column(
              children: [
                if (a != null)
                  ListTile(title: Text(a['credit']), subtitle: Text(a['alt'])),
                if (loading) ...[
                  if (a?['poster'] != null)
                    SizedBox(
                      height: 200,
                      child: Image.network(
                        a!['poster'],
                        errorBuilder: (_, e, s) => const SizedBox.shrink(),
                      ),
                    ),
                  const LinearProgressIndicator(),
                  hint('Connecting to video…'),
                ] else if (failed ||
                    a == null ||
                    presentation(a) == Presentation.processing) ...[
                  hint(
                    'Video unavailable or still processing. Check your connection or try again later.',
                  ),
                  OutlinedButton(onPressed: load, child: const Text('Retry')),
                ] else if (web != null)
                  SizedBox(
                    height: (box.maxHeight * 0.65).clamp(260.0, 740.0),
                    child: WebViewWidget(controller: web!),
                  )
                else if (c != null) ...[
                  SizedBox(
                    height: (box.maxHeight * 0.65).clamp(260.0, 740.0),
                    child: Center(
                      child: AspectRatio(
                        aspectRatio: c.value.aspectRatio,
                        child: VideoPlayer(c),
                      ),
                    ),
                  ),
                  if (c.value.isBuffering) const LinearProgressIndicator(),
                  VideoProgressIndicator(
                    c,
                    allowScrubbing: true,
                    padding: const EdgeInsets.symmetric(vertical: 20),
                  ),
                  IconButton(
                    tooltip: c.value.isPlaying ? 'Pause' : 'Play',
                    icon: Icon(
                      c.value.isPlaying ? Icons.pause : Icons.play_arrow,
                    ),
                    onPressed: () =>
                        guarded(c.value.isPlaying ? c.pause : c.play),
                  ),
                ] else
                  hint(
                    'Embedding unavailable. The original may require sign-in or be restricted.',
                  ),
                if (a != null &&
                    a['url'] is String &&
                    providerOrigin(a['kind'], a['url']))
                  TextButton.icon(
                    onPressed: () => guarded(() => openLink(a['url'])),
                    icon: const Icon(Icons.open_in_new),
                    label: Text(
                      a['kind'] == 'youtube'
                          ? 'Open on YouTube'
                          : 'Open on Instagram',
                    ),
                  ),
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: const Text('Return to instructions'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
