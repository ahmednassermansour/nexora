#!/usr/bin/env python3
"""Builds the two-page A4 handout:

  page 1  the site name and a QR code that opens the repository
  page 2  the classes used, and what each one does

The brand name and the repository URL are read from brand.php, so the PDF always
follows the one place the project keeps them.
"""

import argparse
import io
import os
import re

import qrcode
from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.lib.units import mm
from reportlab.platypus import (Image, Paragraph, SimpleDocTemplate, Spacer,
                                Table, TableStyle)

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)


def read_brand():
    source = open(os.path.join(ROOT, 'brand.php'), encoding='utf-8').read()
    def grab(key, default=''):
        m = re.search(r"'%s'\s*=>\s*'([^']*)'" % key, source)
        return m.group(1) if m else default
    return {
        'name': grab('name', 'Nexora'),
        'full_name': grab('full_name', grab('name', 'Nexora')),
        'tagline': grab('tagline', ''),
        'repo_url': grab('repo_url', ''),
        'site_url': grab('site_url', ''),
    }


CLASSES = [
    ('Entity', 'Base class. Builds an object from a database row and maps column names to properties.'),
    ('Client', 'A customer company: name, industry, contact, city, client since. Walks to its projects.'),
    ('Engineer', 'A staff engineer: role, specialization, certification, salary. Walks to their projects.'),
    ('ServiceItem', 'A system or service on the price list, with category, unit price and vendor.'),
    ('Project', 'The engagement: one client, a set of engineers, a set of systems, its invoices and invoiced total.'),
    ('Invoice', 'A bill raised against a project: amount, dates, status, payments, paid total and balance.'),
    ('Payment', 'One payment received against an invoice: amount, date, method, reference.'),
    ('Repo', 'All reads and writes: create, read, update, delete, the two link tables, cascade deletes and the invoice status rule.'),
    ('Reports', 'The 19 named queries: aggregates, GROUP BY, joins, LIKE, LEFT JOIN ... IS NULL.'),
    ('ProjectStatus', 'Enum of the project lifecycle: planned, active, on hold, completed, cancelled.'),
    ('ServiceCategory', 'Enum of the installed system types: cabling, networking, CCTV, servers, cybersecurity, VoIP.'),
    ('InvoiceStatus', 'Enum of the billing states: draft, issued, partially paid, paid, overdue.'),
    ('PaymentMethod', 'Enum of how money arrived: bank transfer, cheque, cash, card.'),
    ('Db', 'The PDO connection and the small query helpers every page uses.'),
    ('Brand', 'The single place the brand name lives; every page and this PDF read it.'),
]


def build(out_path, brand):
    styles = getSampleStyleSheet()
    title = ParagraphStyle('t', parent=styles['Title'], fontName='Helvetica-Bold',
                           fontSize=30, leading=34, alignment=TA_CENTER,
                           textColor=colors.HexColor('#101828'), spaceAfter=4)
    sub = ParagraphStyle('s', parent=styles['Normal'], fontName='Helvetica',
                         fontSize=12, leading=16, alignment=TA_CENTER,
                         textColor=colors.HexColor('#475467'))
    small = ParagraphStyle('m', parent=styles['Normal'], fontName='Helvetica',
                           fontSize=9, leading=12, alignment=TA_CENTER,
                           textColor=colors.HexColor('#475467'))
    h2 = ParagraphStyle('h2', parent=styles['Heading2'], fontName='Helvetica-Bold',
                        fontSize=15, leading=18, textColor=colors.HexColor('#101828'),
                        spaceAfter=8)
    body = ParagraphStyle('b', parent=styles['Normal'], fontName='Helvetica',
                          fontSize=9.5, leading=13)
    cell = ParagraphStyle('c', parent=styles['Normal'], fontName='Helvetica-Bold',
                          fontSize=9.5, leading=12, textColor=colors.HexColor('#101828'))

    doc = SimpleDocTemplate(out_path, pagesize=A4,
                            leftMargin=22 * mm, rightMargin=22 * mm,
                            topMargin=20 * mm, bottomMargin=18 * mm,
                            title=brand['name'] + ' - web version',
                            author=brand['full_name'])

    story = [Spacer(1, 18 * mm), Paragraph(brand['name'], title),
             Paragraph('Client, project and billing system &middot; web version', sub),
             Spacer(1, 4 * mm), Paragraph(brand['tagline'], small),
             Spacer(1, 14 * mm)]

    if brand['repo_url']:
        qr = qrcode.QRCode(version=None, error_correction=qrcode.constants.ERROR_CORRECT_M,
                           box_size=12, border=2)
        qr.add_data(brand['repo_url'])
        qr.make(fit=True)
        buf = io.BytesIO()
        qr.make_image(fill_color='#101828', back_color='white').save(buf, format='PNG')
        buf.seek(0)
        size = 92 * mm
        story.append(Image(buf, width=size, height=size))
        story.append(Spacer(1, 8 * mm))
        story.append(Paragraph('Scan to open the repository', sub))
        story.append(Spacer(1, 3 * mm))
        story.append(Paragraph(brand['repo_url'], small))
    if brand['site_url']:
        story.append(Spacer(1, 6 * mm))
        story.append(Paragraph('Live demo: ' + brand['site_url'], small))

    story.append(Spacer(1, 14 * mm))
    story.append(Paragraph('Built with PHP 8 and MySQL. The same six entities and five relations as the '
                           'desktop object-oriented database project, with a web interface.', small))

    # ------------------------------------------------------------------ page 2
    from reportlab.platypus import PageBreak
    story.append(PageBreak())
    story.append(Paragraph(brand['name'] + ' &mdash; classes used', h2))
    rows = [[Paragraph('Class', cell), Paragraph('What it does', cell)]]
    for name, description in CLASSES:
        rows.append([Paragraph(name, cell), Paragraph(description, body)])
    table = Table(rows, colWidths=[36 * mm, 130 * mm], repeatRows=1)
    table.setStyle(TableStyle([
        ('VALIGN', (0, 0), (-1, -1), 'TOP'),
        ('BACKGROUND', (0, 0), (-1, 0), colors.HexColor('#eef2f8')),
        ('TEXTCOLOR', (0, 0), (-1, 0), colors.HexColor('#101828')),
        ('LINEBELOW', (0, 0), (-1, -1), 0.4, colors.HexColor('#d7dde7')),
        ('TOPPADDING', (0, 0), (-1, -1), 4),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 4),
        ('LEFTPADDING', (0, 0), (-1, -1), 6),
        ('RIGHTPADDING', (0, 0), (-1, -1), 6),
    ]))
    story.append(table)
    story.append(Spacer(1, 5 * mm))
    story.append(Paragraph('Relations: Client 1&ndash;* Project, Engineer *&ndash;* Project, ServiceItem *&ndash;* Project, '
                           'Project 1&ndash;* Invoice, Invoice 1&ndash;* Payment.', small))

    doc.build(story)


if __name__ == '__main__':
    brand = read_brand()
    parser = argparse.ArgumentParser()
    parser.add_argument('--repo', default=brand['repo_url'])
    parser.add_argument('--site', default=brand['site_url'])
    parser.add_argument('--out', default=os.path.join(ROOT, 'docs', brand['name'] + '-web-version.pdf'))
    args = parser.parse_args()
    brand['repo_url'] = args.repo
    brand['site_url'] = args.site
    build(args.out, brand)
    print(args.out)
