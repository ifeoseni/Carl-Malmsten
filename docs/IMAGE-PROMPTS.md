# Site pictures: prompts for Gemini

1. Paste each prompt into Gemini (signed in) and download the picture at full size.
2. Save the four files in `storage/app/image-drop/` with the names shown.
3. Run `php artisan site:images --from=storage/app/image-drop` (add `--force` to replace).

The site then makes the phone, tablet and desktop sizes and lazy-loads them.
Before using a picture, check it for faces, text, odd details or a watermark, and that it looks like the Okanagan.

### individual.png

```
Create a photorealistic 16:9 image. A quiet gravel path following the shore of a calm Okanagan lake at early morning, ponderosa pines, hills across the water. Natural landscape photography, soft low light, calm muted palette of forest green, warm bronze and ivory, realistic detail. Set in Kelowna, British Columbia, Canada: the Okanagan Valley with Okanagan Lake, dry grassy benches and ponderosa pines. No faces, no text, no signs, no logos, no watermarks.
```

### couples.png

```
Create a photorealistic 16:9 image. Two empty wooden Adirondack chairs side by side on a small dock facing Okanagan Lake at dusk, soft hills beyond. Natural landscape photography, soft low light, calm muted palette of forest green, warm bronze and ivory, realistic detail. Set in Kelowna, British Columbia, Canada: the Okanagan Valley with Okanagan Lake, dry grassy benches and ponderosa pines. No faces, no text, no signs, no logos, no watermarks.
```

### men.png

```
Create a photorealistic 16:9 image. A single walker seen small and from behind on a ridge trail above a forested Okanagan valley and lake, morning mist. Natural landscape photography, soft low light, calm muted palette of forest green, warm bronze and ivory, realistic detail. Set in Kelowna, British Columbia, Canada: the Okanagan Valley with Okanagan Lake, dry grassy benches and ponderosa pines. No faces, no text, no signs, no logos, no watermarks.
```

### approach.png

```
Create a photorealistic 16:9 image. A wide view over an Okanagan valley with a long lake, forested and grassy hills in layers, evening light. Natural landscape photography, soft low light, calm muted palette of forest green, warm bronze and ivory, realistic detail. Set in Kelowna, British Columbia, Canada: the Okanagan Valley with Okanagan Lake, dry grassy benches and ponderosa pines. No faces, no text, no signs, no logos, no watermarks.
```
## About and Fees pictures (not made yet)

Save to Downloads as `carl-about` and `carl-fees`, then copy them into `storage/app/image-drop/` as `about.png` and `fees.png` and run `php artisan site:images about fees --from=storage/app/image-drop`.

### carl-about

```
Create a photorealistic landscape photograph in 16:9, high resolution. Still water of Okanagan Lake in Kelowna, British Columbia, Canada, at first light, with ponderosa pine branches framing one side and faint hills reflected in the water. A quiet, clear mood. Keep the main subject near the centre. Natural and realistic, soft low light, muted palette of forest green, warm bronze and ivory. No people, no text, no signs, no logos, no watermarks.
```

### carl-fees

```
Create a photorealistic landscape photograph in 16:9, high resolution. A simple wooden boardwalk leading through dry golden grass toward Okanagan Lake in Kelowna, British Columbia, Canada, with ponderosa pines and soft hills beyond. Inviting and open, early morning. Keep the boardwalk near the centre. Natural and realistic, soft low light, muted palette of forest green, warm bronze and ivory. No people, no text, no signs, no logos, no watermarks.
```
