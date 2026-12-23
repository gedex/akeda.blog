"""Refreshes posts.json from the public akeda.blog API. Run: python3 local/fetch-posts.py

The API returns rendered HTML, so blocks are put back around the elements that need them.
"""
import html, json, pathlib, re, urllib.request

API = "https://public-api.wordpress.com/wp/v2/sites/akeda.blog/posts?per_page=100&_fields=slug,date,title,content,excerpt"


def block(name, inner, attrs=""):
    return f"<!-- wp:{name}{' ' + attrs if attrs else ''} -->\n{inner}\n<!-- /wp:{name} -->"


def image(match):
    src = re.search(r'src="([^"]+)"', match[0])[1]
    ident = re.search(r"wp-image-(\d+)", match[0])
    alt = re.search(r'alt="([^"]*)"', match[0])
    cls = f' class="wp-image-{ident[1]}"' if ident else ""
    attrs = f'{{"id":{ident[1]},"sizeSlug":"large"}}' if ident else '{"sizeSlug":"large"}'
    cap = re.search(r"<figcaption.*?</figcaption>", match[0], re.S)
    return block("image", f'<figure class="wp-block-image size-large"><img src="{src}" alt="{alt[1] if alt else ""}"{cls}/>{cap[0] if cap else ""}</figure>', attrs)


IMAGE = r'<figure class="wp-block-image[^>]*>.*?</figure>'


def to_blocks(content):
    if "wp-block-" not in content:
        return content
    out = []
    pattern = re.compile(r'<figure class="wp-block-gallery.*?</figure>\s*</figure>|<figure class="wp-block-image.*?</figure>|<figure class="wp-block-table.*?</figure>|<p\b.*?</p>|<h[2-6]\b.*?</h[2-6]>|<ul\b.*?</ul>|<ol\b.*?</ol>|<pre\b.*?</pre>', re.S)
    for match in pattern.finditer(content):
        part = match[0]
        if part.startswith('<figure class="wp-block-gallery'):
            inner = "\n\n".join(image(m) for m in re.finditer(IMAGE, part.split(">", 1)[1], re.S))
            out.append(block("gallery", f'<figure class="wp-block-gallery has-nested-images columns-default is-cropped">{inner}</figure>', '{"linkTo":"none"}'))
        elif part.startswith('<figure class="wp-block-image'):
            out.append(image(match))
        elif part.startswith('<figure class="wp-block-table'):
            out.append(block("table", re.sub(r'<figure class="[^"]*">', '<figure class="wp-block-table">', part), '{"hasFixedLayout":false}'))
        elif part.startswith("<p"):
            out.append(block("paragraph", re.sub(r' class="wp-block-paragraph"', "", part)))
        elif part.startswith("<h"):
            level = part[2]
            out.append(block("heading", re.sub(r"^<h\d[^>]*>", f'<h{level} class="wp-block-heading">', part), "" if level == "2" else f'{{"level":{level}}}'))
        else:
            out.append(block("html", part))
    return "\n\n".join(out)


posts = json.load(urllib.request.urlopen(API))
data = [
    {
        "post_name": p["slug"],
        "post_title": html.unescape(p["title"]["rendered"]),
        "post_date": p["date"].replace("T", " "),
        "post_content": to_blocks(p["content"]["rendered"]),
    }
    for p in posts
]
pathlib.Path(__file__).with_name("posts.json").write_text(json.dumps(data, indent="\t", ensure_ascii=False) + "\n")
print(len(data), "posts")
