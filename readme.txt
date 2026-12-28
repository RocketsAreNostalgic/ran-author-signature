=== RAN Author Signature ===
Contributors: rocketsarenostalgic
Tags: signature, author, sign-off, block, accessibility
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
<!-- x-release-please-start-version -->
Stable tag: 0.1.0
<!-- x-release-please-end -->
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add your handwritten sign-off to posts and pages.

== Description ==

RAN Author Signature lets the people who write for your site end a post the way they'd end a letter, with a few words and their own signature.

Each author adds a picture of their signature to their WordPress profile once. A phone photo of ink on paper is enough, because the plugin can remove the paper. After that, they put the **Author Signature** block at the end of a post, and it shows their sign-off with their signature under it. It suits a letter from the editor, a note from a theater's director, or any post that comes from a person and not a company.

= It always follows the post's author =

The signature comes from the post's author, whoever adds the block. If you change the author, the signature changes too.

An author who hasn't added a picture still gets a sign-off, with their name in place of the signature.

= Readable on any background =

A signature in black ink disappears on a dark page. By default, this one takes the color of the text around it, so the same picture works on light and dark backgrounds and in high-contrast mode. If you'd like to keep your own ink, turn off **Match the text color** in the block's settings, or add `match_text="no"` to the shortcode.

= For people who use a screen reader =

A signature is a picture, so it needs words too. Screen readers say whose signature it is, and authors can change the name that's read out. If you print the name below the signature, it's only read once.

= Privacy =

The plugin sets no cookies and contacts no other service. Your signature is an image on a public page, so anyone can copy it. Don't use the one you sign contracts with.

This plugin is made by [Rockets Are Nostalgic](https://rocketsarenostalgic.com/). We also make [other WordPress plugins](https://wordpress.org/plugins/author/rocketsarenostalgic/).

== Installation ==

1. In **Plugins → Add Plugin**, search for "RAN Author Signature", then install and activate it.
2. Open your **Profile**, which is under **Users** if you're an administrator, and find **Author Signature**. Write your sign-off, choose your image and save.
3. Add the **Author Signature** block to the end of a post.

== Frequently Asked Questions ==

= How do I make an image of my signature? =

Photograph it, or scan it. These make the biggest difference to a photo:

* Sign with a dark pen on plain white paper. Pale ink is hard to tell from a shadow.
* Fill the photo with paper. The edge of a table can be mistaken for ink.
* Keep your signature to about half the width of the photo. With too little paper around it, thick strokes can come out hollow.
* Use even light, such as daylight from a window, and keep your shadow off the paper.

Choose the photo in your profile and press **Remove background**. The plugin takes out the paper, crops the picture to your signature and saves the result as a new image in your Media Library. This happens in your browser, so the photo isn't sent to any other service. Your original photo stays in the Media Library, and you can delete it.

Check the preview before you save. If strokes are missing or there are extra marks, try another photo. The same tips are in **Users → RAN Author Signature**, or under **Profile** if you're not an administrator. If you have a **RAN Apps** menu, look there instead.

If you already have an image with a transparent background, use that. Any image should be at least 600 pixels wide.

= Can I change the sign-off for one post, or leave it out? =

Yes. The block's **Sign-off** setting shows the one in the author's profile. Change it for that post, or clear it to have none. **Use the profile's sign-off** puts it back. To have none in any of your posts, clear it in your profile.

= Can I use it without the block editor? =

Yes, with a shortcode. This one uses your saved sign-off:

`[ran_author_signature]`

This one changes the sign-off for a single post and prints your name below:

`[ran_author_signature sign_off="See you there," show_name="yes"]`

To leave the sign-off out, use `sign_off=""`.

= Why can't I upload an image? =

WordPress doesn't let Contributors upload files. An administrator can add your signature by editing your user account.

On multisite, only a network administrator can edit other people's accounts. They need to open **Users** on your own site, not in Network Admin, because each site has its own signatures.

= My signature doesn't match the text color. Why? =

Its background may not be transparent. If it's a photo or scan, press **Remove background** in your profile.

Or your images may load from another domain, such as a CDN. Browsers don't allow those to be recolored, so the signature appears in its own ink. **Remove background** can't read them either, so prepare the image in an image editor instead.

= My signature is missing from the page. Why? =

Some CDN plugins move your images to another domain after the page is built, too late for this plugin to notice. Turn off **Match the text color** in the block's settings, or add `match_text="no"` to the shortcode, and the signature appears in its own ink.

= Does it work on multisite? =

Yes. You can activate it for one site or the whole network. Authors have a separate signature on each site, because the image is in that site's Media Library.

= What happens if I delete the plugin? =

The signatures disappear from your posts, and everyone's saved sign-offs are deleted. The images stay in your Media Library. Posts that use the shortcode will show it as text, so remove those first.

== Source code ==

The block's script is minified. Its readable source is in the plugin's `blocks` folder, and the build command is [on GitHub](https://github.com/RocketsAreNostalgic/ran-author-signature).

== Screenshots ==

1. A letter from a theater's director, ending with a sign-off and signature.
2. The signature in the author's profile, with a preview on light and dark backgrounds.
3. The block in the editor, with its settings.

== Changelog ==

= 0.2.0 =
* You can use a photo of your signature. Press **Remove background** in your profile, and the plugin takes out the paper, crops the picture to your signature and saves it as a new image. Your original photo stays in your Media Library.
* JPEG images work too, with or without removing the background.
* The plugin's page now has tips for taking a good photo, and authors can open it too. It's moved from **Settings** to **Users**, or **Profile** if you're not an administrator.
* If you can open pages for more than one of our plugins, they're now together under RAN Apps in the sidebar.
* `show_name="no"` in the shortcode now leaves the name out. Before, it was printed anyway.
* To show your signature in its own ink with the shortcode, add `match_text="no"`. The block already had a setting for this.
* The block's **Sign-off** setting now shows the sign-off that's in use. Clear it, or use `sign_off=""` in the shortcode, to leave the sign-off out of one post.
* The signature now appears in emails and reader views too.
* When you change a post's author and save, the editor now shows the new author's signature.
* The preview in your profile no longer goes blank as you type if your image is on another domain.

= 0.1.0 =
* The first version, with the Author Signature block, a shortcode, and a sign-off and signature in each author's profile.

See the [full history on GitHub](https://github.com/RocketsAreNostalgic/ran-author-signature/blob/main/CHANGELOG.md).
