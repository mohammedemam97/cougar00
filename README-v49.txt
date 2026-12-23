COUGAR v49 - Full Clean Build

Base:
- Product Editor role from v41 preserved.
- Google SEO / sitemap / robots / dynamic product metadata from v42 preserved.
- Original WHY Group 3D GSAP section from v48 integrated as the first video section.

3D VIDEO SECTION
- Uses the original WHY Group video URL directly:
  https://assets.cdn.filesafe.space/IlZJiijRtzAqCBMiyeFY/media/6948fa9d8cae8f2fd767c039.mp4
- To replace it later, edit the <source src=...> inside public_html/index.html.
- Background image was removed; section background is black.

ASSET CLEANUP
Unused local media was removed. All remaining image/video files under public_html/assets are referenced by the current website code/database mapping.
Removed:
- assets/video/desktop-video-01.mp4
- assets/video/mobile-video-01.mp4
- assets/images/accessories/accessory-detail-01.jpg
- assets/images/accessories/accessory-detail-02.jpg
- assets/images/accessories/accessory-detail-08.jpg
- assets/images/accessories/accessory-detail-12.jpg

ADMIN ROLES
- Emam97 = full admin
- Moustafa87 = product_editor only

Fresh database seed:
- Emam97 password: Emam@1997
- Moustafa87 password: Mostafa&osha1

Cache version: v20260921-49
