"""Render a Code Tech HTML document to A4 PDF with Chrome.
Usage: python render.py book.html book.pdf [preview_dir]
Keep base.css, fonts/ and assets/ next to book.html. Reports pages whose content overflows.
Needs: pip install playwright (uses the installed Google Chrome, no browser download)."""
import pathlib, sys
from playwright.sync_api import sync_playwright

JS = """() => [...document.querySelectorAll('section.pg')].flatMap((p, i) => {
  const ft = p.querySelector('.ft'), pr = p.getBoundingClientRect();
  const limit = ft ? ft.getBoundingClientRect().top - 4 : pr.bottom;
  const worst = Math.max(0, ...[...p.querySelectorAll('.in *')].map(e => e.getBoundingClientRect())
    .filter(r => r.height > 0).map(r => r.bottom - limit));
  return worst > 2 ? [[i + 1, Math.round(worst)]] : [];
})"""

src, out = pathlib.Path(sys.argv[1]).resolve(), pathlib.Path(sys.argv[2]).resolve()
with sync_playwright() as p:
    browser = p.chromium.launch(channel="chrome")
    page = browser.new_page(viewport={"width": 794, "height": 1123})
    page.goto(src.as_uri(), wait_until="networkidle")
    page.evaluate("document.fonts.ready.then(() => 1)")
    print("overflow [page, px]:", page.evaluate(JS))
    page.pdf(path=str(out), prefer_css_page_size=True, print_background=True)
    if len(sys.argv) > 3:
        previews = pathlib.Path(sys.argv[3]); previews.mkdir(parents=True, exist_ok=True)
        page.emulate_media(media="print")
        for i, section in enumerate(page.query_selector_all("section.pg"), 1):
            section.screenshot(path=str(previews / f"page-{i:02d}.png"))
    browser.close()
print("wrote", out)
