from pathlib import Path
pdf = Path('report_validation.pdf').read_bytes()
print(repr(pdf[:1500]))
