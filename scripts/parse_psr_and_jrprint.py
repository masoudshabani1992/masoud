import re
import os
import email
from email import policy
from bs4 import BeautifulSoup

def extract_mht(mht_path, output_dir):
    os.makedirs(output_dir, exist_ok=True)
    with open(mht_path, 'rb') as f:
        msg = email.message_from_binary_file(f, policy=policy.default)
    
    img_idx = 0
    main_html = None
    for part in msg.walk():
        ct = part.get_content_type()
        if ct == 'text/html' and main_html is None:
            main_html = part.get_payload(decode=True).decode('utf-8', errors='ignore')
        elif ct.startswith('image/'):
            img_data = part.get_payload(decode=True)
            img_ext = ct.split('/')[-1]
            if img_ext == 'jpeg':
                img_ext = 'jpg'
            img_name = f"step_{img_idx:03d}.{img_ext}"
            with open(os.path.join(output_dir, img_name), 'wb') as img_f:
                img_f.write(img_data)
            img_idx += 1
            
    if main_html:
        with open(os.path.join(output_dir, 'report.html'), 'w', encoding='utf-8') as out_f:
            out_f.write(main_html)
        
        soup = BeautifulSoup(main_html, 'html.parser')
        
        # Extract all text paragraphs / steps
        text_lines = []
        for elem in soup.find_all(['p', 'div', 'td', 'th', 'span', 'li', 'h1', 'h2', 'h3', 'h4']):
            t = elem.get_text(strip=True)
            if t and len(t) > 2 and t not in text_lines:
                text_lines.append(t)
                
        with open(os.path.join(output_dir, 'extracted_text.txt'), 'w', encoding='utf-8') as txt_f:
            txt_f.write('\n'.join(text_lines))
            
    print(f"Extracted {mht_path} -> {output_dir}: {img_idx} images, HTML, and text saved.")

extract_mht('google_drive/مقوایی.mht', 'extracted_cardboard_psr')
extract_mht('google_drive/Recording_20261205_1827.mht', 'extracted_laminated_psr')
