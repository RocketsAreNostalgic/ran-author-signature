![RAN Author Signature. Add your handwritten sign-off to posts and pages.](https://raw.githubusercontent.com/RocketsAreNostalgic/ran-author-signature/main/wordpress-org/assets/banner-1544x500.png)

# RAN Author Signature

**Overview** · Rockets Are Nostalgic

---

RAN Author Signature lets the people who write for a WordPress site end a post with their own sign-off and handwritten signature. Each author adds a picture of their signature to their profile once. The **Author Signature** block, or a shortcode, then shows the signature of whoever wrote the post.

It sets no cookies and contacts no other service.

## What you need

- WordPress 6.8 or newer.
- PHP 8.0 or newer.

## Install

1. Download `ran-author-signature-<version>.zip` and its `.zip.sha256` file from [Releases](https://github.com/RocketsAreNostalgic/ran-author-signature/releases). Do not use GitHub's **Source code** archives, because they omit the packaged release layout.
2. Verify the download checksum. On macOS or Linux, run:

    ```sh
    shasum -a 256 -c ran-author-signature-*.zip.sha256
    ```

    On Windows, run `Get-FileHash ran-author-signature-*.zip` in PowerShell and confirm the hash matches the `.zip.sha256` file.

3. In WordPress, open **Plugins → Add Plugin → Upload Plugin**, upload the ZIP, and activate **RAN Author Signature**.

Until this plugin is listed in the WordPress.org Plugin Directory, updates arrive by downloading and uploading the newer release ZIP from GitHub Releases.

## Use

1. Open your **Profile**, which is under **Users** if you're an administrator, and find **Author Signature**. Write a sign-off and choose an image of your signature. If it's a photo or scan, press **Remove background**. Then save.
2. Add the **Author Signature** block (`ran/author-signature`) to the end of a post.

The block's **Sign-off** setting shows the one in the author's profile, and follows it if they change it later. Type something else to change it for that post, or clear it to leave it out. **Use the profile's sign-off** puts it back.

In the classic editor, use the shortcode. This one changes the sign-off for a single post and prints the author's name below:

```text
[ran_author_signature sign_off="See you there," show_name="yes"]
```

Without `sign_off`, it uses the one in the author's profile. Use `sign_off=""` to leave it out. Add `match_text="no"` to show the ink in its own color.

## Limits worth knowing first

- **It always uses the post's author,** whoever adds the block or shortcode. If you change the author, the signature changes too.
- **The background has to be transparent for the signature to match your text.** **Remove background** in the profile does this for a photo or scan of dark ink on plain paper. It runs in the browser, and saves a new image next to the original. A table edge can be mistaken for ink, and a signature that fills the photo can lose the middle of its thick strokes. The overview page (**Users → RAN Author Signature**, or under **Profile** for people who can't manage users, or **RAN Apps → Author Signature** if you have that menu) has tips for taking the photo, and the profile has a preview to check before saving. By default the signature takes the color of the text around it, by using the image as a CSS mask. A solid background would become a solid block, so the plugin shows that image as it is.
- **Images on another domain keep their own ink.** Browsers don't allow them as masks. This affects sites that load images from a CDN. If a CDN plugin moves the images after the page is built, the signature can go missing. Turn off **Match the text color** in the block, or use `match_text="no"`.
- **Contributors can't upload an image,** because WordPress doesn't let them upload files. An administrator can add one to their account. On multisite, that has to be a network administrator, using that site's own **Users** screen. Until then, their posts show their name.
- **On multisite,** authors have a separate signature on each site.
- **Anyone can copy a signature from a public page.** Don't use the one you sign contracts with.

## Where next

Support for this standalone GPLv2 plugin is best effort and provided as-is, with no service-level agreement. Report security vulnerabilities privately through the organization security policy rather than opening a public issue.

- [Quality checks](https://github.com/RocketsAreNostalgic/ran-author-signature/blob/main/QUALITY.md): local source checks, generated-asset checks, and archive verification commands.
- [Release process](https://github.com/RocketsAreNostalgic/ran-author-signature/blob/main/RELEASE.md): how versions, release archives, and WordPress.org handoffs work.
- [Support](https://github.com/RocketsAreNostalgic/.github/blob/main/SUPPORT.md): what to include in a question or bug report, and what to leave out.
- [Contributing](https://github.com/RocketsAreNostalgic/.github/blob/main/CONTRIBUTING.md): how to report issues and suggest changes.
- [Security](https://github.com/RocketsAreNostalgic/.github/blob/main/SECURITY.md): how to report security vulnerabilities privately.

## License

Licensed under [GPL-2.0-or-later](LICENSE), including the images. Rockets Are Nostalgic™ and our logos are our trademarks, and the license doesn't give permission to use them as your own brand. This project is independent, and isn't affiliated with or endorsed by WordPress.
