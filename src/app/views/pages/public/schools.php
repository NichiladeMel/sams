<?php
declare(strict_types=1);

$schools = [
    ['id' => 'lakeview-primary', 'name' => 'Lakeview Primary School', 'address' => '12 Lake Road, Colombo', 'district' => 'Colombo', 'email' => 'admissions@lakeview.example', 'phone' => '011 234 5678'],
    ['id' => 'riverbend-primary', 'name' => 'Riverbend Primary School', 'address' => '18 River Road, Gampaha', 'district' => 'Gampaha', 'email' => 'admissions@riverbend.example', 'phone' => '033 234 5678'],
    ['id' => 'hillcrest-primary', 'name' => 'Hillcrest Primary School', 'address' => '24 Hill Road, Kandy', 'district' => 'Kandy', 'email' => 'admissions@hillcrest.example', 'phone' => '081 234 5678'],
    ['id' => 'seaview-primary', 'name' => 'Seaview Primary School', 'address' => '8 Coast Road, Galle', 'district' => 'Galle', 'email' => 'admissions@seaview.example', 'phone' => '091 234 5678'],
    ['id' => 'garden-primary', 'name' => 'Garden Primary School', 'address' => '31 Garden Lane, Colombo', 'district' => 'Colombo', 'email' => 'admissions@garden.example', 'phone' => '011 234 5679'],
];
$districts = array_unique(array_column($schools, 'district'));
sort($districts);
$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$requestedDistrict = $_GET['district'] ?? '';
$district = in_array($requestedDistrict, $districts, true) ? $requestedDistrict : '';
$selection = $_GET['school'] ?? null;
$school = is_string($selection) ? (array_column($schools, null, 'id')[$selection] ?? null) : null;
$filters = array_filter(['q' => $query, 'district' => $district], static fn(string $value): bool => $value !== '');
$resultsUrl = '/schools' . ($filters ? '?' . http_build_query($filters) : '');
$matches = array_filter($schools, static function (array $entry) use ($query, $district): bool {
    return ($district === '' || $entry['district'] === $district)
        && ($query === '' || stripos(implode(' ', [
            $entry['name'], $entry['address'], $entry['email'], $entry['phone'],
        ]), $query) !== false);
});
?>

<div class="public-school">
    <header class="school-topbar">
        <nav class="school-width" aria-label="Breadcrumb">
            <a href="/">SAMS</a> <span aria-hidden="true">›</span>
            <a href="<?= e($resultsUrl) ?>">Schools</a>
        </nav>
    </header>
    <?php if ($selection !== null): ?>
        <main class="school-width">
            <?php if ($school !== null): ?>
                <?php require __DIR__ . '/../../partials/public/school-profile.php'; ?>
            <?php else: ?>
                <h1>School not found</h1>
                <p><a href="<?= e($resultsUrl) ?>">Back to schools</a></p>
            <?php endif; ?>
        </main>
    <?php else: ?>
        <main class="school-directory">
<section class="directory-section" id="schools">

    <div class="container">

        <div class="section-header">

            <span class="section-tag">
                SCHOOL DIRECTORY
            </span>

            <h1 class="section-title">Find a School</h1>

            <p class="section-subtitle">
                Browse institution information available in SAMS before
                you sign in. Search by school name, address, email or
                phone number.
            </p>

        </div>


        <div class="search-filter-wrapper">

            <form
                class="search-bar-container"
                action="/schools"
                method="get"
            >
                <?php if ($district !== ''): ?>
                    <input type="hidden" name="district" value="<?= e($district) ?>">
                <?php endif; ?>

                <span class="search-icon" aria-hidden="true">

                    <svg
                        width="16"
                        height="16"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    >
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="m20 20-4-4"></path>
                    </svg>

                </span>


                <input
                    type="search"
                    name="q"
                    value="<?= e($query) ?>"
                    class="search-input"
                    placeholder="Search for a school by name, address, email or phone..."
                    aria-label="Search public school directory"
                >


                <button
                    class="btn btn-primary"
                    type="submit"
                >
                    Search Schools
                </button>

            </form>

        </div>


        <section class="school-directory-results" aria-labelledby="directory-results-title">
            <div class="school-directory-toolbar">
                <h2 id="directory-results-title"><?= count($matches) ?> <?= count($matches) === 1 ? 'school' : 'schools' ?></h2>
                <form method="get" action="/schools">
                    <?php if ($query !== ''): ?>
                        <input type="hidden" name="q" value="<?= e($query) ?>">
                    <?php endif; ?>
                    <label for="district">District</label>
                    <select name="district" id="district">
                        <option value="">All districts</option>
                        <?php foreach ($districts as $option): ?>
                            <option value="<?= e($option) ?>"<?= $option === $district ? ' selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="school-button" type="submit">Filter</button>
                </form>
            </div>
            <?php if ($matches): ?>
                <ul class="school-directory-grid">
                    <?php foreach ($matches as $entry): ?>
                        <li class="school-card">
                            <a class="school-directory-link" href="/schools?<?= e(http_build_query(['school' => $entry['id']] + $filters)) ?>">
                                <img src="/assets/images/public/school-crest.png" width="88" height="88" alt="">
                                <div>
                                    <h3><?= e($entry['name']) ?></h3>
                                    <p><?= e($entry['address']) ?></p>
                                </div>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No schools match your search. <a href="/schools">Clear filters</a></p>
            <?php endif; ?>
        </section>
    </div>
</section>
        </main>
    <?php endif; ?>
</div>