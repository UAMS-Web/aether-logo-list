Written against v0.1.1.

A page needs a list of only some of the logo list items: for example every partner except the ones also labeled `Archived`. The block's category and label selections, each with a display logic, express that.

## Steps

1. Edit the page and open the Logo List block.
2. Under **Categories to Display**, select one or more categories.
3. If you selected more than one, set **Display Logic for Categories**:
   - **any**: an item shows when it is filed under at least one selected category.
   - **all**: an item shows only when it is filed under every selected category.
   - **not**: an item shows only when it is filed under none of the selected categories.
4. To narrow the list further, select one or more entries under **Organizations Labels** and set **Display Logic for Organization Labels** the same way. An item must pass both filters to show.
5. Save the page and check that the list holds the items you expect.

An empty selection applies no filter. A block with categories but no labels filters by category alone.

## Reference

- [Reference](Reference.md): the block's settings, and the query scopes behind the two filters.
