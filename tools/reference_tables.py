"""Перенос длинных имён и распределение ширины справочных таблиц."""
import re


def reference_widths(markup):
    from html import escape, unescape
    from urllib.parse import unquote

    def cell_content(markup):
        markup = markup.replace("<wbr>", "")
        def shorten(match):
            attrs, label = match.groups()
            if ' title="' in attrs:
                return match[0]
            href = re.search(r' href="([^"]+)"', attrs)
            if not href:
                return match[0]
            target = unquote(unescape(href[1]))
            value = unescape(re.sub(r"<[^>]+>", "", label))
            if "/" in value and len(value) > 16 and target.split("#")[0].rstrip("/").endswith(value.rstrip("/")):
                tail = value.rstrip("/").split("/")[-1]
            elif "#L" in target and re.fullmatch(r"[A-Za-z][\w.]+", value) and len(value) > 14:
                tail = value.split(".")[-1]
            else:
                return match[0]
            words = re.sub(r"(?<=[a-z])(?=[A-Z])", " ", tail).replace("_", " ").replace("-", " ")
            return '<a'+attrs+' title="'+escape(value, quote=True)+'">'+escape(words)+'</a>'
        return re.sub(r"<a\b([^>]*)>(.*?)</a>", shorten, markup, flags=re.S)

    def table(match):
        source = match[0]
        head = re.search(r"<tr\b[^>]*>(.*?)</tr>", source, re.S)
        if not head:
            return source
        widths = re.findall(r'<th\b[^>]*\bwidth="(\d+)"', head[1])
        if len(widths) not in (2, 3) or sum(map(int, widths)) != 1000:
            return source
        def row(match):
            col = iter(widths)
            def cell(match):
                extra = re.sub(r'\s+width="[^"]*"', "", match[1])
                weight = next(col, None)
                hint = (' width="' + str(int(weight) // 10) + '%"') if weight else ""
                return '<td'+extra+hint+'>'+cell_content(match[2])+'</td>'
            return re.sub(r"<td\b([^>]*)>(.*?)</td>", cell, match[0], flags=re.S)
        source = re.sub(r"(<th\b[^>]*>)(.*?)(</th>)", lambda m: m[1]+cell_content(m[2])+m[3], source, flags=re.S)
        return re.sub(r"<tr\b[^>]*>.*?</tr>", row, source, flags=re.S)

    return re.sub(r"<table\b[^>]*>(?:(?!<table\b).)*?</table>", table, markup, flags=re.S)
