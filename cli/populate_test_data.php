<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * CLI script to populate a syllabus with test data.
 *
 * Usage: php populate_test_data.php --cmid=399
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');

$cmid = 399; // Hardcoded for this test run.

$cm = get_coursemodule_from_id('syllabus', $cmid, 0, false, MUST_EXIST);
$syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);

$sections = $DB->get_records('syllabus_sections', ['syllabusid' => $syllabus->id], 'sortorder ASC');

$now = time();

foreach ($sections as $section) {
    $content = '';

    switch ($section->sectiontype) {
        case 'introduction':
            $content = <<<'HTML'
<h3>Welcome to Introduction to Theology</h3>

<p>Welcome to this foundational course in Christian theology. This module is designed to introduce you to the
major themes, methods, and traditions of theological inquiry. Whether you are preparing for pastoral ministry,
academic study, or simply deepening your understanding of the Christian faith, this course will equip you with
the critical tools and conceptual frameworks necessary for thoughtful theological reflection.</p>

<p>Theology — literally "words about God" — is not merely an academic exercise. It is a living discipline rooted
in the worshipping community of faith and shaped by centuries of careful reflection on Scripture, tradition,
reason, and experience. In this course, we approach theology from within the <strong>social constructivist</strong>
tradition, recognising that our understanding of God is formed in community, through dialogue, and in the context
of our lived experience.</p>

<p>Drawing on the <strong>Community of Inquiry</strong> framework, you will be encouraged to develop your own
theological voice through meaningful engagement with your peers, your instructors, and the primary texts of the
Christian tradition. This course values <em>teaching presence</em> (structured guidance), <em>social presence</em>
(authentic interaction), and <em>cognitive presence</em> (deep critical thinking).</p>

<h4>Course Overview</h4>
<ul>
    <li><strong>Module Code:</strong> THE101</li>
    <li><strong>Credits:</strong> 12 NQF credits</li>
    <li><strong>NQF Level:</strong> 5</li>
    <li><strong>Duration:</strong> One semester (14 weeks)</li>
    <li><strong>Delivery Mode:</strong> Online with weekly interactive forums</li>
    <li><strong>Lecturer:</strong> Dr A. Sample, PhD</li>
    <li><strong>Contact:</strong> a.sample@example.org</li>
</ul>

<h4>Prerequisites</h4>
<p>There are no formal prerequisites for this course. A willingness to read carefully, think critically, and
engage respectfully with diverse perspectives is essential.</p>
HTML;
            break;

        case 'outcomes':
            $content = <<<'HTML'
<p>Upon successful completion of this module, students will be able to:</p>

<h4>Knowledge &amp; Understanding (Remember, Understand)</h4>
<ol>
    <li><strong>Define</strong> key theological terms including revelation, soteriology, Christology, pneumatology,
    ecclesiology, and eschatology.</li>
    <li><strong>Describe</strong> the historical development of Christian theology from the patristic period to the
    contemporary era.</li>
    <li><strong>Explain</strong> the relationship between Scripture, tradition, reason, and experience in theological
    method (the Wesleyan Quadrilateral).</li>
    <li><strong>Distinguish</strong> between the major theological traditions: Reformed, Catholic, Orthodox, Wesleyan,
    Pentecostal, and Liberation theologies.</li>
</ol>

<h4>Application &amp; Analysis (Apply, Analyse)</h4>
<ol start="5">
    <li><strong>Apply</strong> theological categories to contemporary ethical and pastoral issues in the African context.</li>
    <li><strong>Analyse</strong> primary theological texts, identifying key arguments, presuppositions, and theological
    commitments.</li>
    <li><strong>Compare</strong> and <strong>contrast</strong> at least two major theological traditions on a selected
    doctrine (e.g., atonement, sacraments, or the nature of the church).</li>
</ol>

<h4>Evaluation &amp; Synthesis (Evaluate, Create)</h4>
<ol start="8">
    <li><strong>Evaluate</strong> the strengths and limitations of different theological approaches to a contemporary
    issue.</li>
    <li><strong>Formulate</strong> a personal theological position on a selected doctrine, supported by Scripture,
    tradition, and reasoned argument.</li>
    <li><strong>Construct</strong> a short theological essay demonstrating integration of sources, critical thinking,
    and clear communication.</li>
</ol>

<h4>Assessment Alignment</h4>
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Outcome</th>
            <th>Bloom's Level</th>
            <th>Assessment</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>1–3</td><td>Remember / Understand</td><td>Quizzes, Forum Discussions</td></tr>
        <tr><td>4–5</td><td>Understand / Apply</td><td>Tradition Comparison Essay</td></tr>
        <tr><td>6–7</td><td>Analyse / Compare</td><td>Primary Text Analysis</td></tr>
        <tr><td>8–9</td><td>Evaluate / Create</td><td>Theological Position Paper</td></tr>
        <tr><td>10</td><td>Create</td><td>Final Integrative Essay</td></tr>
    </tbody>
</table>
HTML;
            break;

        case 'studymaterials':
            $content = <<<'HTML'
<h4>Prescribed Textbooks</h4>
<ol>
    <li>
        <strong>McGrath, A.E.</strong> (2017). <em>Christian Theology: An Introduction</em>. 6th ed. Oxford: Wiley-Blackwell.<br>
        <span class="text-muted">ISBN: 978-1118869574</span><br>
        This is the primary textbook for the course. All students must obtain a copy (print or digital).
    </li>
    <li>
        <strong>Olson, R.E.</strong> (2013). <em>The Mosaic of Christian Belief: Twenty Centuries of Unity and Diversity</em>.
        2nd ed. Downers Grove: IVP Academic.<br>
        <span class="text-muted">ISBN: 978-0830839872</span>
    </li>
</ol>

<h4>Recommended Reading</h4>
<ul>
    <li><strong>Grenz, S.J., Guretzki, D. &amp; Nordling, C.F.</strong> (1999). <em>Pocket Dictionary of Theological Terms</em>.
    Downers Grove: IVP Academic.</li>
    <li><strong>Mbiti, J.S.</strong> (1990). <em>African Religions and Philosophy</em>. 2nd ed. Oxford: Heinemann.</li>
    <li><strong>González, J.L.</strong> (2010). <em>The Story of Christianity</em>. 2 vols. Rev. ed. New York: HarperOne.</li>
    <li><strong>Kärkkäinen, V-M.</strong> (2013). <em>Christ and Reconciliation: A Constructive Christian Theology for the
    Pluralistic World</em>. Grand Rapids: Eerdmans.</li>
</ul>

<h4>Online Resources</h4>
<ul>
    <li><strong>Bible Gateway</strong> — <a href="https://www.biblegateway.com" target="_blank">biblegateway.com</a>
    — Multiple translations for Scripture study.</li>
    <li><strong>The Encyclopedia of Christianity Online</strong> — Available through the SATS library portal.</li>
    <li><strong>Theopedia</strong> — <a href="https://www.theopedia.com" target="_blank">theopedia.com</a>
    — A helpful encyclopaedic reference (use critically).</li>
    <li><strong>SATS Digital Library</strong> — Access journal articles, e-books, and databases via your student portal.</li>
</ul>

<h4>Weekly Reading Schedule</h4>
<table class="table table-striped">
    <thead>
        <tr><th>Week</th><th>Topic</th><th>McGrath Chapters</th><th>Olson Chapters</th></tr>
    </thead>
    <tbody>
        <tr><td>1</td><td>What is Theology?</td><td>Ch. 1</td><td>Ch. 1–2</td></tr>
        <tr><td>2</td><td>Sources &amp; Methods</td><td>Ch. 2–3</td><td>Ch. 3</td></tr>
        <tr><td>3</td><td>The Doctrine of God</td><td>Ch. 8</td><td>Ch. 7–8</td></tr>
        <tr><td>4</td><td>The Trinity</td><td>Ch. 9</td><td>Ch. 9</td></tr>
        <tr><td>5</td><td>Creation &amp; Providence</td><td>Ch. 7</td><td>Ch. 10</td></tr>
        <tr><td>6</td><td>Theological Anthropology</td><td>Ch. 10</td><td>Ch. 11–12</td></tr>
        <tr><td>7</td><td>Christology</td><td>Ch. 11–12</td><td>Ch. 13–14</td></tr>
        <tr><td>8</td><td>Soteriology</td><td>Ch. 13–14</td><td>Ch. 15–16</td></tr>
        <tr><td>9</td><td>Pneumatology</td><td>Ch. 15</td><td>Ch. 17</td></tr>
        <tr><td>10</td><td>Ecclesiology</td><td>Ch. 16</td><td>Ch. 18–19</td></tr>
        <tr><td>11</td><td>Sacraments</td><td>Ch. 17</td><td>Ch. 20</td></tr>
        <tr><td>12</td><td>Eschatology</td><td>Ch. 18</td><td>Ch. 21</td></tr>
        <tr><td>13</td><td>Theology in Africa</td><td>—</td><td>—</td></tr>
        <tr><td>14</td><td>Review &amp; Integration</td><td>—</td><td>—</td></tr>
    </tbody>
</table>
HTML;
            break;

        case 'assessments':
            $content = <<<'HTML'
<p>Assessment in this module is designed to build progressively from foundational knowledge to higher-order
theological thinking. All assessments are aligned with the module outcomes and weighted to encourage sustained
engagement throughout the semester.</p>

<h4>Assessment Summary</h4>
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Assessment</th>
            <th>Weight</th>
            <th>Due Date</th>
            <th>Bloom's Level</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Weekly Discussion Forums (×10)</td>
            <td>15%</td>
            <td>Weekly (Weeks 2–13)</td>
            <td>Understand / Apply</td>
        </tr>
        <tr>
            <td>Doctrine Quizzes (×4)</td>
            <td>10%</td>
            <td>Weeks 4, 7, 10, 13</td>
            <td>Remember / Understand</td>
        </tr>
        <tr>
            <td>Primary Text Analysis</td>
            <td>15%</td>
            <td>Week 6</td>
            <td>Analyse</td>
        </tr>
        <tr>
            <td>Tradition Comparison Essay</td>
            <td>20%</td>
            <td>Week 9</td>
            <td>Analyse / Evaluate</td>
        </tr>
        <tr>
            <td>Theological Position Paper</td>
            <td>20%</td>
            <td>Week 12</td>
            <td>Evaluate / Create</td>
        </tr>
        <tr>
            <td>Final Integrative Essay</td>
            <td>20%</td>
            <td>Week 14</td>
            <td>Create</td>
        </tr>
    </tbody>
</table>

<h4>Assessment Details</h4>

<h5>1. Weekly Discussion Forums (15%)</h5>
<p>Each week, you will respond to a theological question or prompt posted in the course forum. Initial posts
(250–300 words) are due by <strong>Wednesday</strong>; at least two substantive responses to peers are due by
<strong>Friday</strong>. This assessment embodies the <em>Community of Inquiry</em> model: you are expected to
demonstrate cognitive presence (critical thinking), social presence (respectful engagement), and build on the
teaching presence provided in the weekly overview.</p>

<h5>2. Doctrine Quizzes (10%)</h5>
<p>Four short online quizzes (20 questions each, multiple choice and short answer) will test your grasp of
key terms, biblical references, and historical developments covered in the readings. Quizzes are timed
(30 minutes) and may be attempted once.</p>

<h5>3. Primary Text Analysis (15%)</h5>
<p>Select one primary theological text from the provided list (e.g., an excerpt from Augustine's
<em>Confessions</em>, Luther's <em>95 Theses</em>, or Barth's <em>Church Dogmatics</em>). Write a
1,500-word analytical essay identifying the author's key theological claims, method, context, and
contemporary relevance.</p>

<h5>4. Tradition Comparison Essay (20%)</h5>
<p>Choose one doctrine (e.g., atonement, baptism, or ecclesiology) and compare how two different theological
traditions understand it. Your 2,000-word essay must engage with primary and secondary sources and demonstrate
fair, critical comparison. This assessment targets Bloom's <em>Analyse</em> and <em>Evaluate</em> levels.</p>

<h5>5. Theological Position Paper (20%)</h5>
<p>Develop a 2,500-word paper articulating your own theological position on a selected doctrine. You must
engage with at least three scholarly sources, demonstrate awareness of alternative viewpoints, and ground
your argument in Scripture. This is a <em>Create</em>-level assessment requiring original theological synthesis.</p>

<h5>6. Final Integrative Essay (20%)</h5>
<p>A 3,000-word essay responding to a comprehensive question released in Week 12. This essay requires you to
integrate material from across the entire module, demonstrating breadth of understanding and depth of
theological reflection.</p>

<h4>Submission &amp; Academic Integrity</h4>
<p>All written assessments must be submitted via the Moodle assignment portal in <strong>PDF format</strong>,
using <strong>Turabian referencing style</strong>. SATS's academic integrity policy applies to all submissions.
Plagiarism detection (Turnitin) is enabled for all essays.</p>

<h4>Late Submission Policy</h4>
<p>Late submissions will be penalised at <strong>5% per day</strong> for up to five days, after which a mark
of zero will be awarded unless an extension has been granted in advance.</p>
HTML;
            break;

        case 'bibliography':
            $content = <<<'HTML'
<p>The following bibliography provides the full list of sources referenced in the development of this course,
as well as additional resources for further study. Students wishing to explore any topic in greater depth
are encouraged to consult these works.</p>

<h4>Primary Textbooks</h4>
<ul>
    <li>McGrath, A.E. 2017. <em>Christian Theology: An Introduction</em>. 6th ed. Oxford: Wiley-Blackwell.</li>
    <li>Olson, R.E. 2013. <em>The Mosaic of Christian Belief: Twenty Centuries of Unity and Diversity</em>. 2nd ed.
    Downers Grove: IVP Academic.</li>
</ul>

<h4>Systematic &amp; Historical Theology</h4>
<ul>
    <li>Berkhof, L. 1996. <em>Systematic Theology</em>. New combined ed. Grand Rapids: Eerdmans.</li>
    <li>Erickson, M.J. 2013. <em>Christian Theology</em>. 3rd ed. Grand Rapids: Baker Academic.</li>
    <li>González, J.L. 2010. <em>The Story of Christianity</em>. 2 vols. Rev. ed. New York: HarperOne.</li>
    <li>Grenz, S.J. 2000. <em>Theology for the Community of God</em>. Grand Rapids: Eerdmans.</li>
    <li>Grudem, W. 2020. <em>Systematic Theology</em>. 2nd ed. Grand Rapids: Zondervan Academic.</li>
    <li>Kärkkäinen, V-M. 2013. <em>Christ and Reconciliation: A Constructive Christian Theology for the
    Pluralistic World</em>. Grand Rapids: Eerdmans.</li>
    <li>Migliore, D.L. 2014. <em>Faith Seeking Understanding: An Introduction to Christian Theology</em>.
    3rd ed. Grand Rapids: Eerdmans.</li>
    <li>Pelikan, J. 1971–1989. <em>The Christian Tradition: A History of the Development of Doctrine</em>.
    5 vols. Chicago: University of Chicago Press.</li>
</ul>

<h4>African Theology &amp; Contextual Perspectives</h4>
<ul>
    <li>Bediako, K. 1995. <em>Christianity in Africa: The Renewal of a Non-Western Religion</em>.
    Edinburgh: Edinburgh University Press.</li>
    <li>Mbiti, J.S. 1990. <em>African Religions and Philosophy</em>. 2nd ed. Oxford: Heinemann.</li>
    <li>Mugambi, J.N.K. 1995. <em>From Liberation to Reconstruction: African Christian Theology after
    the Cold War</em>. Nairobi: East African Educational Publishers.</li>
    <li>Orobator, A.E. 2008. <em>Theology Brewed in an African Pot</em>. Maryknoll: Orbis Books.</li>
    <li>Turaki, Y. 1999. <em>Christianity and African Gods: A Method in Theology</em>.
    Potchefstroom: IRS.</li>
</ul>

<h4>Theological Method &amp; Prolegomena</h4>
<ul>
    <li>Grenz, S.J. &amp; Franke, J.R. 2001. <em>Beyond Foundationalism: Shaping Theology in a
    Postmodern Context</em>. Louisville: Westminster John Knox.</li>
    <li>Grenz, S.J., Guretzki, D. &amp; Nordling, C.F. 1999. <em>Pocket Dictionary of Theological
    Terms</em>. Downers Grove: IVP Academic.</li>
    <li>Vanhoozer, K.J. 2005. <em>The Drama of Doctrine: A Canonical-Linguistic Approach to Christian
    Theology</em>. Louisville: Westminster John Knox.</li>
</ul>

<h4>Philosophy of Education &amp; Pedagogy</h4>
<ul>
    <li>Anderson, L.W. &amp; Krathwohl, D.R. (eds). 2001. <em>A Taxonomy for Learning, Teaching, and
    Assessing: A Revision of Bloom's Taxonomy of Educational Objectives</em>. New York: Longman.</li>
    <li>Garrison, D.R., Anderson, T. &amp; Archer, W. 2000. Critical inquiry in a text-based environment:
    Computer conferencing in higher education. <em>The Internet and Higher Education</em>, 2(2–3):87–105.</li>
    <li>Vygotsky, L.S. 1978. <em>Mind in Society: The Development of Higher Psychological Processes</em>.
    Cambridge, MA: Harvard University Press.</li>
</ul>

<h4>Reference Works</h4>
<ul>
    <li>Cross, F.L. &amp; Livingstone, E.A. (eds). 2005. <em>The Oxford Dictionary of the Christian
    Church</em>. 3rd rev. ed. Oxford: Oxford University Press.</li>
    <li>Hastings, A., Mason, A. &amp; Pyper, H. (eds). 2000. <em>The Oxford Companion to Christian
    Thought</em>. Oxford: Oxford University Press.</li>
    <li>McKim, D.K. 2014. <em>The Westminster Dictionary of Theological Terms</em>. 2nd ed.
    Louisville: Westminster John Knox.</li>
</ul>
HTML;
            break;

        default:
            continue 2;
    }

    $DB->update_record('syllabus_sections', (object)[
        'id' => $section->id,
        'content' => $content,
        'contentformat' => FORMAT_HTML,
        'timemodified' => $now,
    ]);

    echo "Updated section: {$section->title}\n";
}

// Also update the syllabus timemodified.
$DB->update_record('syllabus', (object)[
    'id' => $syllabus->id,
    'timemodified' => $now,
]);

echo "\nDone. All sections populated with Introduction to Theology test data.\n";
