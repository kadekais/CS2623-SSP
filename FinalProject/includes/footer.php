<?php

// footer.php - bottom of every page
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

$footer_date = new DateTime('now', chicago_tz());
?>
    </main>
    <footer>
        <p>&copy; <?php echo h($footer_date->format('Y')); ?> Kaden Johnston - CS2623 Final Project</p>
    </footer>
</body>
</html>
