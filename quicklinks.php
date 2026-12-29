<?php
// Resource centre: links grouped by category, with search and filter
require_once __DIR__ . '/includes/header.php';

$categories = ['academic' => '📚 Academic resources', 'services' => '🎓 Student services',
               'university' => '🏛️ University information', 'staff' => '🧑‍🏫 Staff resources'];
$links = visible_links($conn);
?>
<h2>Quick links</h2>
<label for="find">Search links</label>
<input type="search" id="find">
<label for="cat">Category</label>
<select id="cat">
    <option value="">All categories</option>
    <?php foreach ($categories as $key => $label): ?><option value="<?= $key ?>"><?= $label ?></option><?php endforeach; ?>
</select>

<?php foreach ($categories as $key => $label):
    $group = array_filter($links, fn($l) => $l['category'] === $key);
    if (!$group) { continue; } ?>
    <section data-cat="<?= $key ?>">
        <h3><?= $label ?></h3>
        <div class="cards">
        <?php foreach ($group as $l): $external = preg_match('#^https?://#', $l['link']); ?>
            <article>
                <h4><a href="<?= e($l['link']) ?>" <?= $external ? 'target="_blank" rel="noopener"' : '' ?>><?= e($l['title']) ?><?= $external ? ' ↗' : '' ?></a></h4>
                <p><?= e($l['description']) ?></p>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>
<p id="none" hidden>No links match your search.</p>
<script>
const find = document.getElementById('find'), cat = document.getElementById('cat');
function filter() {
    let shown = 0;
    document.querySelectorAll('section[data-cat]').forEach(section => {
        let count = 0;
        section.querySelectorAll('article').forEach(card => {
            card.hidden = !card.textContent.toLowerCase().includes(find.value.toLowerCase());
            if (!card.hidden) count++;
        });
        section.hidden = !count || (cat.value !== '' && section.dataset.cat !== cat.value);
        if (!section.hidden) shown++;
    });
    document.getElementById('none').hidden = shown > 0;
}
find.oninput = cat.onchange = filter;
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
