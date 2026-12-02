# Messy Look — blog posts

Every `.md` file in this folder (except this README) is one post on `/blog`.

1. Make a file with a short web-address name: small letters, numbers and dashes only,
   for example `henna-for-grey-hair.md`. The post opens at `/blog/henna-for-grey-hair`.
2. Start the file with this block, then write the post in Markdown below it:

   ```markdown
   ---
   title: Henna for grey hair
   date: 2026-12-10
   description: One line for Google and WhatsApp previews.
   ---

   Write here. **Bold**, *italic*, lists, [links](https://example.com) and ## headings all work.
   ```

3. Commit, push to GitHub and deploy. Newest posts show first.

- `draft: true` in the top block hides a post.
- A post with a `date` in the future stays hidden until that day.
- HTML typed into a post is removed, so only Markdown formatting works.
