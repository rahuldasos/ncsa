import json, re, pathlib
root = pathlib.Path(__file__).resolve().parents[1]
source = pathlib.Path(r'C:\Users\HP\.codex\visualizations\2026\11\02\01a19a80-8279-7271-b4b3-0fbeb56861a0')
categories = json.loads((source/'course-inventory.json').read_text(encoding='utf-8-sig'))
details = {int(c['Id']):c for c in json.loads((source/'course-details.json').read_text(encoding='utf-8-sig'))}
def slug(value):
    return re.sub(r'[^a-z0-9]+','-',value.lower()).strip('-')
rows, cats = {}, []
for index, cat in enumerate(categories):
    name = cat['Category']
    cat_slug = 'short-term-skills' if name == 'Short Term Skill Courses' else 'bosse' if 'BOSSE' in name else slug(name)
    cats.append({'name':name,'slug':cat_slug,'sort_order':index})
    for entry in cat['Courses']:
        ident = int(entry['Url'].split('=')[-1])
        if ident not in rows:
            d=details[ident]; f=d.get('Features',{}); price=re.sub(r'[^0-9.]','',f.get('Fees',''))
            fee_text=''
            for structured in d.get('StructuredData',[]):
                if structured.get('@type')=='FAQPage':
                    for question in structured.get('mainEntity',[]):
                        if 'fee' in question.get('name','').lower(): fee_text+=' '+question.get('acceptedAnswer',{}).get('text','')
            usd=re.search(r'USD\s*\(?\s*\$?\)?\s*(\d[\d,]*(?:\.\d{1,2})?)',fee_text,re.I)
            rows[ident]={'id':ident,'name':entry['Title'],'slug':slug(entry['Title'])+'-'+str(ident),'code':'NCSA-'+str(ident).zfill(4),'source_id':ident,'categories':[], 'duration':f.get('Duration','Contact admissions'),'eligibility':f.get('Eligibility','Contact admissions for entry requirements'),'price_inr':float(price) if price else None,'price_usd':float(usd.group(1).replace(',','')) if usd else None}
        rows[ident]['categories'].append(cat_slug)
out={'categories':cats,'courses':list(rows.values()),'provenance':{'reviewed':'2026-11-02','source':'https://nctaindia.in','scope':'Factual names, category membership, duration, eligibility and published prices. Descriptions and visual assets are original/replacement content; accreditation claims are not imported.'}}
(root/'database/data/catalogue.json').write_text(json.dumps(out,ensure_ascii=False,indent=2),encoding='utf-8')
print(f'{len(cats)} categories / {len(rows)} unique courses prepared')
