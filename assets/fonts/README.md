# Local fonts

The theme loads its fonts from this folder (no Google Fonts request, which is
faster and needs no cookie consent). `assets/css/main.css` expects exactly
these two files:

| File                                   | Font                               | Weights               |
|----------------------------------------|------------------------------------|-----------------------|
| `big-shoulders-display-latin.woff2`    | Big Shoulders Display (headings)   | variable, 100–900     |
| `manrope-latin.woff2`                  | Manrope (text)                     | variable, 200–800     |

Both are free fonts (SIL Open Font License) from Google Fonts.

Thai pages also use (in this folder, from Fontsource, SIL Open Font License):

| File                        | Font                           | Weight |
|-----------------------------|--------------------------------|--------|
| `noto-sans-thai-400.woff2`  | Noto Sans Thai, Thai subset    | 400    |
| `noto-sans-thai-700.woff2`  | Noto Sans Thai, Thai subset    | 700    |

They only cover the Thai letters (`unicode-range` in `main.css`), so they
are only downloaded on pages with Thai text.

## How to get them

1. Open <https://gwfh.mranftl.com/fonts> (google-webfonts-helper).
2. Search "Big Shoulders Display", choose the **latin** subset and
   **woff2**, download, and rename the variable/regular file to
   `big-shoulders-display-latin.woff2`.
   (If only fixed weights are offered, take 800 — the weight used for all
   headings.)
3. Do the same for "Manrope" → `manrope-latin.woff2`.
   (If only fixed weights are offered, change the `@font-face` blocks in
   `main.css` to one block per weight: 400, 700 and 800 are used.)
4. Put both files in this folder and deploy.

Until the files are here, the site falls back to system fonts (nothing
breaks), and `inc/assets.php` does not print the preload tags.
