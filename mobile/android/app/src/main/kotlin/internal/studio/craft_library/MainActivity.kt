package internal.studio.craft_library

import android.graphics.Bitmap
import android.graphics.Color
import android.graphics.pdf.PdfRenderer
import android.os.ParcelFileDescriptor
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.ByteArrayOutputStream
import java.io.File
import java.util.concurrent.Executors

class MainActivity : FlutterActivity() {
    private val worker = Executors.newSingleThreadExecutor()
    override fun configureFlutterEngine(engine: FlutterEngine) {
        super.configureFlutterEngine(engine)
        MethodChannel(engine.dartExecutor.binaryMessenger, "studio/pdf").setMethodCallHandler { call, result ->
            if (call.method != "render") {
                result.notImplemented()
                return@setMethodCallHandler
            }
            worker.execute {
                try {
                    val file = File(requireNotNull(call.argument<String>("path"))).canonicalFile
                    require(file.path.startsWith(filesDir.canonicalPath + File.separator) && file.extension == "pdf")
                    // Closing twice is safe. The outer use also closes the file when it is damaged and no renderer is created.
                    ParcelFileDescriptor.open(file, ParcelFileDescriptor.MODE_READ_ONLY).use { fd ->
                        PdfRenderer(fd).use { pdf ->
                            pdf.openPage(call.argument<Int>("page") ?: 0).use { page ->
                                val scale = 2048.0 / maxOf(page.width, page.height)
                                val bitmap = Bitmap.createBitmap((page.width * scale).toInt(), (page.height * scale).toInt(), Bitmap.Config.ARGB_8888)
                                bitmap.eraseColor(Color.WHITE)
                                page.render(bitmap, null, null, PdfRenderer.Page.RENDER_MODE_FOR_DISPLAY)
                                val output = ByteArrayOutputStream()
                                bitmap.compress(Bitmap.CompressFormat.PNG, 100, output)
                                bitmap.recycle()
                                val data = mapOf("count" to pdf.pageCount, "bytes" to output.toByteArray())
                                runOnUiThread { result.success(data) }
                            }
                        }
                    }
                } catch (e: Throwable) {
                    // Includes OutOfMemoryError. Report it instead of closing the app.
                    runOnUiThread { result.error("pdf", "Unable to render this page", null) }
                }
            }
        }
    }
    override fun onDestroy() {
        worker.shutdown()
        super.onDestroy()
    }
}
