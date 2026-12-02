from pypdf import PdfReader
r = PdfReader("report_validation.pdf")
print("Pages", len(r.pages))
print(r.pages[0].extract_text()[:800].replace("\n", " | "))
