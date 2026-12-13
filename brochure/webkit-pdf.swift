// Print the brochure HTML to PDF with macOS WebKit (keeps JPEG photos compressed). macOS built-ins only.
//   swift webkit-pdf.swift BAAZ-Platform-Brochure.html out.pdf
import Cocoa
import WebKit
import PDFKit

let args = CommandLine.arguments
let htmlURL = URL(fileURLWithPath: args[1]).standardizedFileURL
let outURL = URL(fileURLWithPath: args[2])
let pageW: CGFloat = 1122.52, pageH: CGFloat = 793.7   // 297 × 210 mm in CSS px

class Printer: NSObject, WKNavigationDelegate {
    let web = WKWebView(frame: NSRect(x: 0, y: 0, width: 1122.52, height: 793.7))
    var count = 0
    let merged = PDFDocument()
    func start() { web.navigationDelegate = self; web.loadFileURL(htmlURL, allowingReadAccessTo: htmlURL.deletingLastPathComponent()) }
    func webView(_ w: WKWebView, didFinish n: WKNavigation!) {
        let js = "document.head.insertAdjacentHTML('beforeend','<style>html,body{background:none!important}.page{margin:0!important}</style>'); document.fonts.ready.then(()=>document.querySelectorAll('.page').length)"
        w.evaluateJavaScript(js) { _, _ in
            w.evaluateJavaScript("document.querySelectorAll('.page').length") { r, _ in
                self.count = (r as? Int) ?? 0
                DispatchQueue.main.asyncAfter(deadline: .now() + 2.5) { self.page(0) }
            }
        }
    }
    func page(_ i: Int) {
        if i >= count { merged.write(to: outURL); print("ok", count); NSApp.terminate(nil); return }
        let cfg = WKPDFConfiguration()
        cfg.rect = CGRect(x: 0, y: CGFloat(i) * pageH, width: pageW, height: pageH)
        web.createPDF(configuration: cfg) { result in
            if case .success(let data) = result, let d = PDFDocument(data: data), let p = d.page(at: 0) { self.merged.insert(p, at: self.merged.pageCount) }
            else { print("page", i, "failed") }
            self.page(i + 1)
        }
    }
}
let app = NSApplication.shared
let printer = Printer()
printer.web.frame = NSRect(x: 0, y: 0, width: pageW, height: pageH)
printer.start()
app.run()
