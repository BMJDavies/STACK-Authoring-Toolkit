# Step: preview on STACK's demonstration page

Coordinator. In: an approved file. Out: instructions to the user.

The API container serves STACK's own demonstration page, where a question can
be answered as a student. Tell the user:

1. Open `http://localhost:3080/stack.php`.
2. Under "Or select a file of your own", choose the approved file (give the
   full path), then "Display Question".
3. Type answers: each is validated as it is typed. "Submit Answers" shows the
   score, the feedback and the worked solution.
4. For another variant, put one of the deployed seeds in "Seed" (list them
   from the file's `<deployedseed>` lines) and "Display Question" again.

What the page is not: Moodle. No theme, no tries or penalties, and it needs a
network connection for its scripts (jQuery, Bootstrap, MathJax). The browser
remembers the last file loaded, so choose the file again after any change.
