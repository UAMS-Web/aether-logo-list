By the end of this page you will have a logo list on a page: one category, one item filed under it, and the Logo List block showing that item.

It assumes the add-on is installed (see [Installation (README)](https://github.com/UAMS-Web/aether-logo-list#installation)) in a Statamic site that also runs the [page builder](https://github.com/UAMS-Web/aether-page-builder), and that you can sign in to the Control Panel.

## 1. Create a category

Open the **Logos, Item Category** collection and add an entry. Its title is the category's name, for example `Partners`. A category has no other fields.

## 2. Create a logo list item

Open the **Logo List Item** collection and add an entry. Fill in:

- **Name of Organization** and **Logo of Organization**. The block shows the logo; the name is read by screen readers, and is visible when **Always Display Organization Titles?** is on.
- **Categories**: select the category from step 1.
- **URL for Organization**, if the logo should link somewhere.

Save and publish the entry. Only published items appear in a list.

## 3. Add the block to a page

Edit a page that uses the page builder, add a block, and choose **Logo List** from the Interactive group. Set:

- **Block Heading** and **Background Color**, which the block requires.
- **Categories to Display**: select the category from step 1.

Save the page. The page now shows the item from step 2 in a grid.

**Note:** a block with no category selected lists every item, not none. Select at least one category so the list shows what you intend.

## 4. Change how the list looks

Back in the block, try **List Layout** (grid or vertical list), **Always Display Organization Titles?** and **Enable Links to Organizations?**. Each takes effect when the page is saved.

## Go further

- [Filtering a logo list](Filtering-a-logo-list.md): combine several categories, and narrow by label.
- [Reference](Reference.md): every setting the block offers.
