"""Serve the site over HTTPS with the local certificate in certs/.

The certificate is for localhost on this computer. A public launch
still needs a certificate from a recognised authority for the real address.
"""
import os
import ssl
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import unquote, urlsplit

ROOT = os.path.dirname(os.path.abspath(__file__))
CSP = (
    "default-src 'self'; "
    "script-src 'self'; "
    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    "font-src 'self' https://fonts.gstatic.com; "
    "img-src 'self' https://i.ytimg.com; "
    "frame-src https://www.youtube-nocookie.com https://www.youtube.com; "
    "connect-src 'self' https://formsubmit.co https://www.formsubmit.co; "
    "form-action 'self' https://formsubmit.co https://www.formsubmit.co; "
    "base-uri 'self'; "
    "object-src 'none'; "
    "frame-ancestors 'none'"
)


class Handler(SimpleHTTPRequestHandler):
    server_version = "CAP"
    sys_version = ""

    def version_string(self):
        return "CAP"

    def __init__(self, *args, **kwargs):
        super().__init__(*args, directory=ROOT, **kwargs)

    def blocked(self):
        raw = unquote(urlsplit(self.path).path).replace("\\", "/")
        parts = []
        for part in raw.split("/"):
            if not part or part == ".":
                continue
            if part == "..":
                return True
            parts.append(part)
        if any(part.startswith(".") and part != ".well-known" for part in parts):
            return True
        if parts and parts[0].lower() == "certs":
            return True
        name = parts[-1].lower() if parts else ""
        hidden = (".py", ".pyc", ".pem", ".key", ".pfx", ".crt", ".env")
        return name.endswith(hidden)

    def send_head(self):
        if self.blocked():
            self.send_error(404, "Not found")
            return None
        translated = os.path.realpath(self.translate_path(self.path))
        root = os.path.realpath(ROOT)
        try:
            inside = os.path.commonpath([translated, root]) == root
        except ValueError:
            inside = False
        if not inside:
            self.send_error(404, "Not found")
            return None
        relative = os.path.relpath(translated, root).lower()
        if relative == "certs" or relative.startswith("certs" + os.sep) or relative.endswith((".py", ".pyc", ".pem", ".key", ".pfx", ".crt", ".env")):
            self.send_error(404, "Not found")
            return None
        return super().send_head()

    def list_directory(self, path):
        self.send_error(404, "Not found")
        return None

    def end_headers(self):
        self.send_header("Content-Security-Policy", CSP)
        self.send_header("X-Content-Type-Options", "nosniff")
        self.send_header("Referrer-Policy", "strict-origin-when-cross-origin")
        self.send_header("X-Frame-Options", "DENY")
        self.send_header(
            "Permissions-Policy",
            "camera=(), microphone=(), geolocation=(), payment=(), usb=()",
        )
        self.send_header("Cross-Origin-Opener-Policy", "same-origin")
        self.send_header("Cross-Origin-Resource-Policy", "same-origin")
        self.send_header("X-Permitted-Cross-Domain-Policies", "none")
        headers = getattr(self, "headers", None)
        forwarded = headers.get("X-Forwarded-Proto", "") if headers else ""
        if forwarded.lower() == "https":
            self.send_header("Strict-Transport-Security", "max-age=15552000")
        super().end_headers()


if __name__ == "__main__":
    port = int(os.environ.get("PORT", "8766"))
    server = ThreadingHTTPServer(("127.0.0.1", port), Handler)
    if os.environ.get("HTTPS") == "1":
        cert = os.path.join(ROOT, "certs", "localhost.crt")
        key = os.path.join(ROOT, "certs", "localhost.key")
        context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
        context.minimum_version = ssl.TLSVersion.TLSv1_2
        context.load_cert_chain(cert, key)
        server.socket = context.wrap_socket(server.socket, server_side=True)
    server.serve_forever()
