#!/bin/bash
#
# Question Bank deploy — একটাই ফাইল, যেখানে চলে সেই অনুযায়ী কাজ করে:
#
# নিজের কম্পিউটারে (Git Bash, ডাবল-ক্লিক বা `bash deploy.sh [live|test|both]`):
#   ১. dev branch-এ আছে, সব commit করা এবং push করা কিনা যাচাই
#   ২. npm run build → public/build zip
#   ৩. zip সার্ভারে আপলোড → ~/<domain>/public/build-এ বসানো
#   ৪. সার্ভারে ~/<domain>/deploy.sh চালানো (নিচের সার্ভারের ধাপগুলো)
#
# সার্ভারে (cPanel-এর PHP 8.3 থাকলে, `bash deploy.sh`):
#   git pull → composer → maintenance mode → migrate → cache → queue restart

SERVER_PHP="/opt/cpanel/ea-php83/root/usr/bin/php"

# ================================================================== সার্ভার
if [ -x "$SERVER_PHP" ]; then
    set -e
    PHP="$SERVER_PHP"

    echo "🚀 Deployment started..."

    # Pull the latest code from Git
    git pull origin dev
    echo "✅ Git pull done"

    # Run composer install before artisan down — if the new code doesn't
    # match the old vendor/ folder, artisan down itself will crash, and
    # the next deploy attempt will get stuck at this same spot (deadlock).
    $PHP composer.phar install --no-dev --optimize-autoloader
    echo "✅ Composer done"

    # Copy .env file if it doesn't exist
    if [ ! -f .env ]; then
        cp .env.example .env
        $PHP artisan key:generate
        echo "✅ .env created"
    fi

    $PHP artisan down
    echo "✅ Maintenance mode ON"

    # Migrate
    $PHP artisan migrate --force
    echo "✅ Migration done"

    # Cache clear
    $PHP artisan optimize:clear
    $PHP artisan filament:optimize-clear
    echo "✅ Cache cleared"

    # Cache rebuild
    $PHP artisan optimize
    $PHP artisan filament:optimize
    echo "✅ Cache rebuilt"

    # Force the queue worker to load the new code
    $PHP artisan queue:restart
    echo "✅ Queue restarted"

    $PHP artisan up
    echo "✅ Maintenance mode OFF"

    echo "🎉 Deployment finished!"
    exit 0
fi

# ================================================================== নিজের কম্পিউটার
BRANCH="dev"
HOST="nextfusi@nextfusion.top"
PORT=41
LIVE_DOMAIN="qbank.nextfusion.top"
TEST_DOMAIN="qbank-test.nextfusion.top"

trap 'echo; read -rp "Press ENTER for close..."' EXIT

fail() {
    echo "❌ $1"
    exit 1
}

# ------------------------------------------------------------------ কোথায় deploy
TARGET="$1"
if [ -z "$TARGET" ]; then
    echo "কোথায় deploy করবেন?"
    echo "  1) লাইভ  — $LIVE_DOMAIN"
    echo "  2) টেস্ট — $TEST_DOMAIN"
    echo "  3) দুটোই"
    read -rp "বাছুন (1/2/3): " CHOICE
    case "$CHOICE" in
        1) TARGET="live" ;;
        2) TARGET="test" ;;
        3) TARGET="both" ;;
        *) fail "1, 2 অথবা 3 লিখুন" ;;
    esac
fi

case "$TARGET" in
    live) DOMAINS=("$LIVE_DOMAIN") ;;
    test) DOMAINS=("$TEST_DOMAIN") ;;
    both) DOMAINS=("$TEST_DOMAIN" "$LIVE_DOMAIN") ;;
    *) fail "live, test অথবা both দিন (দেওয়া হয়েছে: $TARGET)" ;;
esac

# ------------------------------------------------------------------ সার্ভারে যা চলবে
# __DOMAIN__ প্রতিটা সাইটের জন্য বদলানো হয়।
REMOTE_TEMPLATE=$(cat <<'REMOTE'
PHP="/opt/cpanel/ea-php83/root/usr/bin/php"
APP="$HOME/__DOMAIN__"
ZIP="$HOME/__DOMAIN__-build.zip"
PUBLIC="$APP/public"

fail() {
    echo "❌ $1"
    rm -f "$ZIP"
    rm -rf "$PUBLIC/build.new"
    exit 1
}

[ -f "$APP/deploy.sh" ] || fail "~/__DOMAIN__/deploy.sh নেই"
[ -f "$APP/.env" ] || fail "~/__DOMAIN__/.env নেই, প্রথম deploy হাতে করুন"
[ -d "$PUBLIC" ] || fail "~/__DOMAIN__/public নেই"

echo "📦 Build বসানো হচ্ছে..."
rm -rf "$PUBLIC/build.new" "$PUBLIC/build.old"
mkdir "$PUBLIC/build.new" || fail "build.new ফোল্ডার বানানো যায়নি"

if command -v unzip >/dev/null 2>&1; then
    unzip -q "$ZIP" -d "$PUBLIC/build.new"
else
    "$PHP" -r '$zip = new ZipArchive(); if ($zip->open($argv[1]) !== true || ! $zip->extractTo($argv[2])) { exit(1); } $zip->close();' "$ZIP" "$PUBLIC/build.new"
fi || fail "build zip extract করা যায়নি"

[ -f "$PUBLIC/build.new/manifest.json" ] || fail "আপলোড করা build-এ manifest.json নেই"

if [ -d "$PUBLIC/build" ]; then
    mv "$PUBLIC/build" "$PUBLIC/build.old"
fi
mv "$PUBLIC/build.new" "$PUBLIC/build" || fail "নতুন build বসানো যায়নি"
rm -rf "$PUBLIC/build.old"
rm -f "$ZIP"
echo "✅ Build বসানো হয়েছে"

echo
echo "🚀 Deploy শুরু..."
cd "$APP" && bash deploy.sh < /dev/null || { echo "❌ deploy.sh ব্যর্থ হয়েছে"; exit 1; }
REMOTE
)

# ------------------------------------------------------------------ লোকাল যাচাই
cd "$(dirname "$0")" || fail "প্রজেক্ট ফোল্ডারে যাওয়া যায়নি"
echo "🔍 Question Bank → ${DOMAINS[*]}"

git fetch -q origin "$BRANCH" || fail "git fetch হয়নি"
[ "$(git branch --show-current)" = "$BRANCH" ] || fail "$BRANCH branch-এ নেই (এখন: $(git branch --show-current))"
[ -z "$(git status --porcelain)" ] || fail "commit করা হয়নি এমন পরিবর্তন আছে — আগে commit করুন (git status)"
[ "$(git rev-list --count "origin/$BRANCH..$BRANCH")" = "0" ] || fail "$BRANCH branch push করা হয়নি"
[ "$(git rev-list --count "$BRANCH..origin/$BRANCH")" = "0" ] || fail "GitHub-এ নতুন commit আছে — আগে git pull করুন, নইলে build পুরনো কোডের হবে"

# ------------------------------------------------------------------ build
echo
echo "🔨 Build হচ্ছে..."
npm run build || fail "build হয়নি"

php -r '
$zip = new ZipArchive();
if ($zip->open("public/build.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { exit(1); }
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("public/build", FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    $zip->addFile($file->getPathname(), str_replace("\\", "/", substr($file->getPathname(), strlen("public/build/"))));
}
exit($zip->close() ? 0 : 1);
' || fail "ZIP হয়নি"

# ------------------------------------------------------------------ আপলোড + deploy (প্রতিটা সাইটে)
FAILED=0
for DOMAIN in "${DOMAINS[@]}"; do
    REMOTE="$(printf '%s\n' "${REMOTE_TEMPLATE//__DOMAIN__/$DOMAIN}" | base64 -w0)"

    echo
    echo "⬆️  $DOMAIN — আপলোড এবং deploy হচ্ছে..."
    if ssh -p "$PORT" "$HOST" "cat > ~/$DOMAIN-build.zip && echo $REMOTE | base64 -d | bash" < public/build.zip; then
        echo "✅ $DOMAIN"
    else
        echo "❌ $DOMAIN"
        FAILED=1
        # লাইভের আগে টেস্ট চলে — টেস্ট ভাঙলে লাইভে যায় না।
        break
    fi
done

rm -f public/build.zip

echo
[ "$FAILED" -eq 0 ] || fail "deploy শেষ হয়নি"
echo "🎉 সব শেষ: ${DOMAINS[*]}"
