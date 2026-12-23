"""Small, offline, HTML-source regression checks. Not a complete search audit."""
from collections import Counter
from html.parser import HTMLParser
import json
from pathlib import Path
import sys

class Inspect(HTMLParser):
    def __init__(self):
        super().__init__()
        self.count = Counter()
        self.ids = Counter()
        self.hrefs = []
        self.canon = []
        self.robots = []
        self.graphs = []
        self.collect = None
        self.content = False
        self.body_text = []
        self.breadcrumbs = 0

    def handle_starttag(self, name, attrs):
        a = {k: v or '' for k, v in attrs}
        classes = a.get('class', '').split()
        if 'id' in a:
            self.ids[a['id']] += 1
        if name == 'main':
            self.content = True
        if name in ['title', 'h1', 'main', 'time']:
            self.count[name] += 1
        if name == 'link' and 'canonical' in a.get('rel', '').lower().split():
            self.canon.append(a.get('href', ''))
        if name == 'meta':
            field = (a.get('name') or a.get('property', '')).lower()
            self.count[field] += 1
            if field in ('robots', 'googlebot'):
                self.robots.append(a.get('content', '').lower())
        if name == 'script' and a.get('type', '').lower() == 'application/ld+json':
            self.collect = []
        if 'rank-math-breadcrumb' in classes or 'cs-crumbs' in classes:
            self.breadcrumbs += 1
        if self.content and name == 'a' and a.get('href','').startswith('#'):
            self.hrefs.append(a['href'][1:])

    def handle_data(self, text):
        if self.collect is not None:
            self.collect.append(text)
        elif self.content:
            self.body_text.append(text)

    def handle_endtag(self, name):
        if name == 'main':
            self.content = False
        if name == 'script' and self.collect is not None:
            self.graphs.append(json.loads(''.join(self.collect)))
            self.collect = None

def inspect(source, expected='', kind=''):
    p = Inspect()
    p.feed(source)
    p.close()
    failures = []
    for key in ('title','main','h1'):
        if p.count[key] != 1:
            failures.append(f'Expected exactly one {key}')
    for key in ('description','og:title','og:url','twitter:card'):
        if p.count[key] > 1:
            failures.append(f'Duplicate {key}')
    if len(p.canon) != 1 or not p.canon[0].startswith(('https://','http://')):
        failures.append('Expected one absolute canonical')
    elif expected and p.canon[0].rstrip('/') != expected.rstrip('/'):
        failures.append(f'Unexpected canonical {p.canon}')
    if any('noindex' in value or 'nosnippet' in value for value in p.robots):
        failures.append('Found noindex or nosnippet on the indexable test URL')
    if p.breadcrumbs > 1:
        failures.append('Multiple theme breadcrumb trails')
    if kind:
        if kind == 'post' and not p.count['time']:
            failures.append('No post publication time')
        if '4.5:1' not in ' '.join(p.body_text):
            failures.append('Missing server-rendered answer')
        for ident in ('color-answer','contrast-steps','contrast-examples','contrast-sources','contrast-questions'):
            if p.ids[ident] != 1 or (ident!='color-answer' and ident not in p.hrefs):
                failures.append(f'Missing or duplicate anchor/link: {ident}')
    print('canonical',p.canon,'JSON-LD blocks',len(p.graphs),'breadcrumbs',p.breadcrumbs,'robots',p.robots)
    return failures

if __name__ == '__main__':
    issues = inspect(Path(sys.argv[1]).read_text(encoding='utf-8'), *sys.argv[2:])
    if issues:
        sys.exit('\n'.join(issues))
