import os
import sys
from pathlib import Path

import fitz

root = Path(__file__).resolve().parents[1]
expected = {
    'receipt-paid.pdf': ['LUNAS', 'Total Tagihan', 'Total Dibayar', 'Sisa Tagihan', 'Rp 150.000', 'Seratus lima puluh ribu rupiah'],
    'receipt-partial.pdf': ['SEBAGIAN LUNAS', 'Total Tagihan', 'Total Dibayar', 'Sisa Tagihan', 'Rp 150.000', 'Rp 100.000', 'Rp 50.000', 'Seratus ribu rupiah'],
    'receipt-unpaid.pdf': ['BELUM LUNAS', 'Total Tagihan', 'Total Dibayar', 'Sisa Tagihan', 'Rp 150.000', 'Nol rupiah'],
}

for filename, needles in expected.items():
    pdf_path = root / 'tmp' / filename
    document = fitz.open(pdf_path)
    assert len(document) == 1, f'{filename}: expected one page, got {len(document)}'
    page = document[0]
    width, height = page.rect.width, page.rect.height
    assert width > height and abs(width - 595.28) < 1.0 and abs(height - 419.53) < 1.0, (
        f'{filename}: unexpected A5 landscape size {width}x{height}'
    )
    text = ' '.join(page.get_text('text').split())
    for needle in needles:
        assert needle in text, f'{filename}: missing text {needle!r}'
    png_path = root / 'tmp' / filename.replace('.pdf', '.png')
    page.get_pixmap(matrix=fitz.Matrix(2, 2), alpha=False).save(png_path)
    print(f'{filename}: PASS page={width:.2f}x{height:.2f} text={len(text)} png={png_path.name}')
