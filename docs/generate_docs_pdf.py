"""Generate the Asafo Print POS user + admin documentation PDF (offline, fpdf2)."""

import os
from fpdf import FPDF

BASE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(BASE, "docs", "Asafo_Print_POS_Documentation.pdf")

# Cross-platform font resolution (bundle fonts/ on Windows).
def _resolve(name):
    cands = [
        os.path.join(BASE, "fonts", name),
        f"/usr/share/fonts/truetype/dejavu/{name}",
        f"C:/Windows/Fonts/{name}",
    ]
    return next((p for p in cands if os.path.exists(p)), cands[0])

FONT = _resolve("DejaVuSans.ttf")
FONT_B = _resolve("DejaVuSans-Bold.ttf")

ACCENT = (255, 215, 0)      # cyber yellow
BLACK = (0, 0, 0)
SURFACE = (26, 26, 26)
TEXT = (226, 226, 226)


class Doc(FPDF):
    def header(self):
        if self.page_no() == 1:
            return
        self.set_font("DejaVu", "", 8)
        self.set_text_color(*TEXT)
        self.cell(0, 6, "Asafo Print POS — Documentation", align="L")
        self.cell(0, 6, "v1.0", align="R", new_x="LMARGIN", new_y="NEXT")
        self.set_draw_color(*ACCENT)
        self.line(self.l_margin, self.get_y(), self.w - self.r_margin, self.get_y())
        self.ln(3)

    def footer(self):
        if self.page_no() == 1:
            return
        self.set_y(-12)
        self.set_font("DejaVu", "", 8)
        self.set_text_color(120, 120, 120)
        self.cell(0, 6, f"Page {self.page_no()}", align="C")


def h1(doc, text):
    doc.set_font("DejaVu", "B", 16)
    doc.set_text_color(*BLACK)
    doc.set_fill_color(*ACCENT)
    doc.cell(0, 10, "  " + text, new_x="LMARGIN", new_y="NEXT", fill=True)
    doc.ln(3)

def h2(doc, text):
    doc.set_font("DejaVu", "B", 12)
    doc.set_text_color(*BLACK)
    doc.cell(0, 8, text, new_x="LMARGIN", new_y="NEXT")
    doc.ln(1)

def body(doc, text):
    doc.set_font("DejaVu", "", 10)
    doc.set_text_color(40, 40, 40)
    doc.multi_cell(0, 5.5, text)
    doc.ln(1)

def bullet(doc, text):
    doc.set_font("DejaVu", "", 10)
    doc.set_text_color(40, 40, 40)
    doc.cell(6, 5.5, "•")
    doc.multi_cell(0, 5.5, text)
    doc.ln(0.5)

def code(doc, text):
    doc.set_font("DejaVu", "", 9)
    doc.set_fill_color(245, 245, 245)
    doc.set_text_color(20, 20, 20)
    doc.multi_cell(0, 5, text, fill=True)
    doc.ln(1)


doc = Doc()
doc.set_auto_page_break(auto=True, margin=15)
doc.add_font("DejaVu", "", FONT)
doc.add_font("DejaVu", "B", FONT_B)
doc.set_margins(18, 18, 18)

# ---- Cover ----
doc.add_page()
doc.set_fill_color(*BLACK)
doc.rect(0, 0, doc.w, doc.h, "F")
doc.set_fill_color(*ACCENT)
doc.rect(0, doc.h/2 - 22, doc.w, 44, "F")
doc.set_xy(0, doc.h/2 - 14)
doc.set_font("DejaVu", "B", 30)
doc.set_text_color(*BLACK)
doc.cell(0, 14, "Asafo Print POS", align="C", new_x="LMARGIN", new_y="NEXT")
doc.set_font("DejaVu", "", 14)
doc.cell(0, 10, "User & Administrator Documentation", align="C", new_x="LMARGIN", new_y="NEXT")
doc.set_xy(0, doc.h - 30)
doc.set_font("DejaVu", "", 10)
doc.set_text_color(*ACCENT)
doc.cell(0, 6, "Developed by NENIFIX · nenifix.com · call 00233202564302", align="C")

# ---- Contents ----
doc.add_page()
h1(doc, "Contents")
for i, t in enumerate([
    "1. Overview", "2. Getting Started", "3. Frontend — New Estimate",
    "4. Orders & Order History", "5. Receipts, PDF & Email", "6. Clients & Subaccounts",
    "7. Materials & Pricing", "8. Analytics & Creditors", "9. Admin — Data Manager",
    "10. Google Drive Backup", "11. REST API (v1) & CLI", "12. MCP Server",
    "13. Remote Updates / CI-CD", "14. Support",
], 1):
    body(doc, f"{t}")

# ---- 1. Overview ----
doc.add_page()
h1(doc, "1. Overview")
body(doc, "Asafo Print POS is an offline-first point-of-sale and business-management "
          "system for print shops. It runs as a native desktop window (no browser needed) "
          "and works fully offline — all data is stored locally in SQLite. Currency is shown "
          "as 'Ghs' after every amount (e.g. '100.00 Ghs').")
h2(doc, "Key features")
bullet(doc, "New Estimate / quoting with services, digital press and large-format items")
bullet(doc, "Client management with per-client subaccounts and a 'reward top submitter' tool")
bullet(doc, "Receipts as on-screen, thermal (80mm) and downloadable PDF (saved to ~/Documents/n9dox)")
bullet(doc, "Email receipts via your SMTP settings")
bullet(doc, "Analytics dashboard, creditors (credit tracking), CRM promotions")
bullet(doc, "Admin Data Manager: export/import (CSV+JSON), Google Drive backup")
bullet(doc, "REST API (v1), a CLI (asafo) and an MCP server for AI agents")

# ---- 2. Getting Started ----
doc.add_page()
h1(doc, "2. Getting Started")
h2(doc, "Launch")
body(doc, "Double-click the desktop shortcut (or run the app launcher). The window opens on "
          "the New Estimate screen. The admin backend is one click away (Backend button in the frame).")
h2(doc, "Admin login")
body(doc, "The admin area is protected by HTTP Basic Auth. Default credentials are set in "
          "settings (change them before deploying to a client).")
h2(doc, "CLI (optional)")
code(doc, "asafo status\nasafo clients list --key <API_KEY>\nasafo serve")

# ---- 3. New Estimate ----
doc.add_page()
h1(doc, "3. Frontend — New Estimate")
body(doc, "The main screen lets staff build a quote:")
bullet(doc, "Pick Digital Press items (paper, finish, foil) and Large Format materials — "
            "all pulled live from the Materials table in Admin.")
bullet(doc, "Add Services (e.g. 'Design') with a price; each appears itemized on the invoice as 'Design 100.00 Ghs'.")
bullet(doc, "Client name/email/mobile are optional; if omitted the order is saved as a guest.")
bullet(doc, "Subtotal, discount and total update live. Click Proceed to advance and submit the order.")
body(doc, "After submission you get a confirmation with Print Receipt (PDF / Thermal), "
          "Download PDF, and Send Receipt to Email (if the client email is present). The screen "
          "auto-redirects to a new estimate after 18 seconds.")

# ---- 4. Orders ----
doc.add_page()
h1(doc, "4. Orders & Order History")
bullet(doc, "Orders menu shows all past orders with instant search by serial or client name.")
bullet(doc, "Click an order to view details, itemized services, and to mark status / payment.")
bullet(doc, "Credit orders appear under Creditors until paid.")

# ---- 5. Receipts ----
doc.add_page()
h1(doc, "5. Receipts, PDF & Email")
bullet(doc, "On-screen receipt: itemized services, subtotal, discount, total — all in 'Ghs' after the figure.")
bullet(doc, "Thermal mode: 80mm-wide HTML layout for receipt printers.")
bullet(doc, "Download PDF: generates a real PDF (fpdf2) and saves a copy to ~/Documents/n9dox.")
bullet(doc, "Send Receipt to Email: uses the SMTP credentials in Admin -> Integration Settings.")

# ---- 6. Clients & Subaccounts ----
doc.add_page()
h1(doc, "6. Clients & Subaccounts")
body(doc, "Clients are searchable by name on the Admin -> Clients page (search box). "
          "Open a client to see their orders, outstanding credit and team.")
h2(doc, "Subaccounts")
body(doc, "A client can have subaccounts (team members / contacts). Add them from the client "
          "detail page. Link each order to a subaccount to track who submitted it.")
bullet(doc, "The Subaccounts table shows each member's submission count.")
bullet(doc, "Click 'Reward Top Submitter' to automatically flag the member with the most "
            "submissions (clears previous rewards first).")

# ---- 7. Materials ----
doc.add_page()
h1(doc, "7. Materials & Pricing")
body(doc, "Admin -> Materials is the single source of truth for pricing. Add/edit/delete "
          "papers, finishes, foils and large-format materials. Prices show as 'Ghs'. The "
          "frontend always reads from here — never hardcode prices in the UI.")

# ---- 8. Analytics & Creditors ----
doc.add_page()
h1(doc, "8. Analytics & Creditors")
bullet(doc, "Analytics: revenue by month, top materials, top clients (all SVG, offline).")
bullet(doc, "Creditors: all pay-later orders with total due; mark paid to clear.")

# ---- 9. Data Manager ----
doc.add_page()
h1(doc, "9. Admin — Data Manager")
bullet(doc, "Export All (ZIP of CSVs) and Export All (JSON) — interoperable with Excel, "
            "Google Sheets, LibreOffice and most apps.")
bullet(doc, "Save ZIP to… / Save JSON to… open a native file dialog to choose where to save.")
bullet(doc, "Import: upload a CSV per table or a full JSON dump (idempotent — existing IDs skipped).")
body(doc, "Export/import is admin-only (the /admin/* area requires auth).")

# ---- 10. Google Drive ----
doc.add_page()
h1(doc, "10. Google Drive Backup")
bullet(doc, "Enable in Admin -> Integration Settings -> Google Drive.")
bullet(doc, "Provide the OAuth client_secret.json path, Save, then click 'Connect Google Drive'.")
bullet(doc, "Use 'Backup to Google Drive' on the Data Manager to push a full export ZIP to "
            "a 'Asafo Print POS Backups' folder in your Drive.")

# ---- 11. REST API & CLI ----
doc.add_page()
h1(doc, "11. REST API (v1) & CLI")
body(doc, "Endpoints (API-key protected via Bearer header or ?api_key=):")
code(doc, "GET  /api/v1/clients        POST /api/v1/clients\n"
          "GET  /api/v1/clients/<id>\n"
          "GET  /api/v1/orders         GET  /api/v1/orders/<id>\n"
          "GET  /api/v1/materials      GET  /api/v1/materials/<id>")
body(doc, "Set the key in Admin -> Integration Settings -> API Access.")
h2(doc, "CLI examples")
code(doc, "asafo clients list --key <KEY>\n"
          "asafo clients create --key <KEY> --name Acme --email a@b.com\n"
          "asafo orders list --key <KEY> --client 12\n"
          "asafo export backup.zip")

# ---- 12. MCP ----
doc.add_page()
h1(doc, "12. MCP Server")
body(doc, "mcp_server.py exposes the data layer as Model Context Protocol tools for AI agents "
          "(Claude Desktop, Cursor). Configure it in your MCP client:")
code(doc, '{ "mcpServers": { "asafo": {\n'
          '  "command": "python",\n'
          '  "args": ["/path/to/asafo_print_pos/mcp_server.py"],\n'
          '  "env": { "ASAFO_BASE": "http://127.0.0.1:8088", "ASAFO_API_KEY": "<key>" } } } }')
body(doc, "Tools: list_clients, get_client, create_client, list_orders, get_order, "
          "list_materials, export_zip, gdrive_backup.")

# ---- 13. Remote Updates ----
doc.add_page()
h1(doc, "13. Remote Updates / CI-CD")
body(doc, "See DEPLOY.md for the full plan. Summary:")
bullet(doc, "Push code to a Git remote and tag (v1.2.3); CI checks and publishes a release.")
bullet(doc, "Each client runs an update agent that pulls, migrates and restarts the app.")
bullet(doc, "Back up the SQLite DB before every update; rollback on failure.")
bullet(doc, "Use a systemd user service so the app auto-starts and self-heals.")

# ---- 14. Support ----
doc.add_page()
h1(doc, "14. Support")
body(doc, "Asafo Print POS is developed and supported by NENIFIX.")
bullet(doc, "Web: nenifix.com")
bullet(doc, "Call / WhatsApp: 00233 20 256 4302  (mobile 0537 511 886)")
bullet(doc, "Email: info@nenifix.com")
doc.ln(4)
doc.set_font("DejaVu", "B", 11)
doc.set_text_color(*BLACK)
doc.multi_cell(0, 6, "Pricing is custom per client — contact NENIFIX for a quote.")

os.makedirs(os.path.dirname(OUT), exist_ok=True)
doc.output(OUT)
print("Wrote", OUT, os.path.getsize(OUT), "bytes")
