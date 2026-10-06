import os
from reportlab.lib.pagesizes import letter
from reportlab.platypus import SimpleDocTemplate, Table, LongTable, TableStyle, Paragraph, Spacer
from reportlab.lib.styles import getSampleStyleSheet
from reportlab.lib import colors

def generate():
    pdf_path = "tests/fixtures/sintetis.pdf"
    os.makedirs(os.path.dirname(pdf_path), exist_ok=True)
    doc = SimpleDocTemplate(pdf_path, pagesize=letter)
    styles = getSampleStyleSheet()
    elements = []

    # Kop
    elements.append(Paragraph("PROFIL INOVASI DAERAH", styles['Title']))
    elements.append(Spacer(1, 12))
    
    data = [
        ["Nomor Registrasi:", "99999"],
        ["Nama Inovasi:", "Inovasi Sintetis"],
        ["Tahapan Inovasi:", "Penerapan"],
        ["Inisiator Inovasi Daerah:", "Kepala Daerah"],
        ["Waktu Uji Coba Inovasi Daerah:", "1 Januari 2024"],
        ["Waktu Penerapan Inovasi Daerah:", "1 Januari 2026"],
    ]
    t_header = Table(data, colWidths=[200, 300])
    t_header.setStyle(TableStyle([
        ('ALIGN', (0,0), (-1,-1), 'LEFT'),
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
    ]))
    elements.append(t_header)
    elements.append(Spacer(1, 24))

    # Tabel Indikator Inovasi
    elements.append(Paragraph("Indikator Inovasi", styles['Heading2']))
    elements.append(Spacer(1, 12))

    table_data = [
        ["No", "Indikator SID", "Informasi", "Bukti Dukung"]
    ]

    # Kita butuh 26 baris total. 6 "Tidak Tersedia" (baris 17, 22-26).
    # 44 URL unik, 1 PNG, 1 YouTube, tautan terpecah.

    # 44 Tautan unik:
    links = [f'https://indeks.inovasi.bskdn.kemendagri.go.id/file{i}.pdf' for i in range(1, 45)]
    
    link_idx = 0
    row_num = 1
    
    for i in range(1, 27):
        if i in [17, 22, 23, 24, 25]:
            table_data.append([str(i), f"Indikator {i}", "Tidak Tersedia", Paragraph("", styles['Normal'])])
        elif i == 26:
            table_data.append([str(i), f"Indikator {i}", "-", Paragraph("", styles['Normal'])])
        elif i == 4:
            table_data.append(["4", "Alat Kerja", "Skor 1", Paragraph("<a href='https://indeks.inovasi.bskdn.kemendagri.go.id/alatkerja.pdf' color='blue'>Alat Kerja</a>", styles['Normal'])])
        elif i == 10:
            table_data.append(["10", "Video Inovasi Daerah", "Skor 5", Paragraph("<a href='https://youtube.com/watch?v=12345' color='blue'>Video Youtube</a>", styles['Normal'])])
        elif i == 11:
            table_data.append(["11", "Gambar PNG", "Skor 2", Paragraph("<a href='https://indeks.inovasi.bskdn.kemendagri.go.id/gambar.png' color='blue'>Gambar PNG</a>", styles['Normal'])])
        elif i == 12:
            # Tautan terpecah: dua kata, dua link berbeda ke URL yang sama (simulasi anotasi terpisah)
            url = links[link_idx]
            link_idx += 1
            p = Paragraph(f"<a href='{url}' color='blue'>Satu </a><a href='{url}' color='blue'>Dua</a>", styles['Normal'])
            table_data.append(["12", "Tautan Terpecah", "Skor 3", p])
        else:
            # Sisa baris diisi dengan sisa URL sampai 44
            row_links = []
            while link_idx < 44 and len(row_links) < 3: # 3 link per baris
                url = links[link_idx]
                row_links.append(f"<a href='{url}' color='blue'>Link {link_idx+1}</a>")
                link_idx += 1
            p = Paragraph("<br/>".join(row_links), styles['Normal'])
            table_data.append([str(i), f"Indikator {i}", "Skor 3", p])

    t = LongTable(table_data, colWidths=[30, 150, 100, 200], repeatRows=1)
    t.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,0), colors.grey),
        ('TEXTCOLOR', (0,0), (-1,0), colors.whitesmoke),
        ('ALIGN', (0,0), (-1,-1), 'LEFT'),
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('INNERGRID', (0,0), (-1,-1), 0.25, colors.black),
        ('BOX', (0,0), (-1,-1), 0.25, colors.black),
    ]))
    
    elements.append(t)
    doc.build(elements)
    print(f"Generated {pdf_path}")

if __name__ == "__main__":
    generate()
