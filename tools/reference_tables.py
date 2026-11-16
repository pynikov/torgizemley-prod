"""Ширины ячеек и переносы идентификаторов в справочных таблицах."""
import re
def text_breaks(value):
    def token(match):
        word=match[0]
        if word.isdecimal() or len(word)<13:return word
        return re.sub(r'(?<=[/_.-])(?=[A-Za-zА-Яа-я0-9])|(?<=[a-z])(?=[A-Z])','<wbr>',word)
    return re.sub(r'[\w./-]{13,}',token,value)
def reference_widths(markup):
    def table(m):
        s=m[0];h=re.search(r'<tr\b[^>]*>(.*?)</tr>',s,re.S)
        if not h:return s
        ws=re.findall(r'<th\b[^>]*\bwidth="(\d+)"',h[1])
        if ws not in (['330','670'],['250','250','500'],['500','500']):return s
        def row(m):
            weights=iter(ws)
            def cell(m):
                w=next(weights,None)
                if w is None:return m[0]
                attrs=re.sub(r'\s+width="[^"]+"','',m[1])
                chunks=re.split(r'(<[^>]+>|&[\w#]+;)',m[2]);content=''.join(text_breaks(c) if i%2==0 else c for i,c in enumerate(chunks))
                return '<td'+attrs+' width="'+str(int(w)//10)+'%">'+content+'</td>'
            return re.sub(r'<td\b([^>]*)>(.*?)</td>',cell,m[0],flags=re.S)
        return re.sub(r'<tr\b[^>]*>.*?</tr>',row,s,flags=re.S)
    return re.sub(r'<table\b[^>]*>(?:(?!<table\b).)*?</table>',table,markup,flags=re.S)
