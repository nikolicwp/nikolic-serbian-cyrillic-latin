<?php
/**
 * Built-in linguistic data for Latin → Cyrillic transliteration.
 *
 * Every pattern is lowercase Serbian Latin. A "|" marks a position where two
 * letters must NOT be merged into a single Cyrillic letter (e.g. "nad|živeti"
 * gives "надживети" and not "наџивети"). A leading "^" anchors the pattern to
 * the beginning of the word.
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

return array(

	/*
	 * d + ž that is NOT "џ" (prefix nad-, pod-, od-, pred- followed by ž).
	 * "odžak" (оџак), "nadžak" (наџак), "džep", "džem" ... stay "џ".
	 */
	'dz_breaks'  => array(
		'nad|živ', 'nad|žnje', 'nad|žnjev', 'nad|žir', 'nad|žet',
		'pod|žup', 'pod|žanr', 'pod|želud', 'pod|žar', 'pod|žnje', 'pod|žnjev', 'pod|žeg', 'pod|žig', 'pod|živ', 'pod|žmir',
		'od|žal', 'od|živ', 'od|žvak', 'od|žubor', 'od|žeg', 'od|žar', 'od|žmir', 'od|žnje', 'od|žnjev',
		'pred|želud', 'pred|živ', 'pred|žet',
		'ispod|ž', 'iznad|ž',
	),

	/*
	 * n + j / l + j that are NOT "њ" / "љ".
	 */
	'nj_breaks'  => array(
		'in|jek', 'in|junk', '^tan|jug',
		'kon|jug', 'kon|junk', 'kon|jekt', 'kon|juktiv',
		'van|jezi', 'van|jevrop', 'van|jugosl',
		'^ben|jamin',
		'^pan|jevrop', '^pan|jeln',
	),

	'lj_breaks'  => array(),

	/*
	 * Only used in "dj → đ" mode (text written without diacritics, "Djordje").
	 * These are d + j that must stay "дј".
	 */
	'dj_breaks'  => array(
		'^od|j', '^pod|j', '^ispod|j', '^iznad|j', '^nadod|j',
		'^nad|jač', '^nad|jev', '^nad|jez', '^nad|jeb', '^nad|jur',
		'^pred|jel', '^pred|jed', '^pred|jahat',
		'^ad|jektiv', '^ad|junkt', '^ad|jutant', '^ad|juv', '^ad|jud',
		'^sud|jel', '^sud|jen',
		'^kod|jen',
	),

	/*
	 * Whole words that, in "dj → đ" mode, override the "^pod|j" / "^od|j"
	 * prefix rules and DO contain "đ" (pođem, pođi ... from "poći").
	 */
	'dj_merge_words' => array(
		'podje', 'podjem', 'podješ', 'podjes', 'podjemo', 'podjete', 'podju', 'podji', 'podjimo', 'podjite',
		'podjoh', 'podjosmo', 'podjoste', 'podjoše', 'podjose', 'podjoše',
	),

	/*
	 * Words that are never transliterated to Cyrillic (brands, common
	 * English / technical words). Case-insensitive, whole-word match.
	 * Words containing q, w, x or y and CamelCase words are skipped
	 * automatically, so they are not listed here.
	 */
	'ignore'     => array(
		'wordpress', 'woocommerce', 'facebook', 'instagram', 'youtube', 'twitter', 'tiktok', 'linkedin', 'viber', 'whatsapp',
		'google', 'gmail', 'iphone', 'ipad', 'apple', 'windows', 'microsoft', 'excel', 'word', 'paypal', 'mastercard',
		'html', 'css', 'php', 'javascript', 'json', 'api', 'url', 'seo', 'ssl', 'http', 'https', 'cookie', 'cookies', 'online', 'offline',
		'email', 'e-mail', 'login', 'logout', 'home', 'shop', 'cart', 'checkout', 'account', 'contact', 'search', 'read', 'next', 'previous',
		'fitness', 'crossfit', 'workout', 'training', 'trainer', 'coach', 'gold', 'silver', 'basic',
		'ok', 'faq', 'wifi', 'bluetooth', 'pro', 'lite',
	),

	/*
	 * Common English words (theme / plugin strings on sites whose WordPress
	 * language is English). They are kept in Latin, and a text fragment made
	 * mostly of them is treated as English and left untouched.
	 * Words that are also Serbian (to, on, me, more, post, top, min ...) are
	 * intentionally not listed.
	 */
	/*
	 * French, Italian, German and Spanish words (and a few English ones the
	 * Serbian dictionary lists) that are read wrong letter by letter
	 * (merci → мерци, cabernet → цабернет): they stay in Latin.
	 */
	'foreign'    => array(
		'bonjour', 'bonsoir', 'merci', 'oui', 'voila', 'voilà', 'creme', 'crème', 'fromage', 'cabernet', 'haute', 'couture', 'rendez', 'vous', 'joie', 'vivre', 'grazie', 'prego', 'osteria', 'gelato', 'lungo', 'pecorino', 'calzone', 'aperol', 'tartufo', 'diavola', 'guten', 'abend', 'sehr', 'nein', 'frau', 'fraulein', 'brezel', 'autobahn', 'gracias', 'adios', 'amiga', 'senor', 'señor', 'senora', 'señora', 'dias', 'sangria', 'mojito', 'hasta', 'luego', 'vamos', 'design', 'creatine'
	),
	'english'    => array(
		'the', 'and', 'of', 'for', 'in', 'with', 'by', 'from', 'at', 'is', 'are', 'or', 'not', 'all', 'new', 'free', 'about', 'privacy', 'policy', 'terms',
		'you', 'your', 'this', 'that', 'be', 'has', 'have', 'was', 'will', 'yes', 'we', 'our', 'us', 'it', 'if', 'but', 'an', 'can', 'here', 'there', 'what', 'when', 'where', 'who', 'how',
		'results', 'result', 'comments', 'comment', 'reply', 'leave', 'posted', 'category', 'categories', 'tags', 'page', 'pages', 'skip', 'content', 'menu', 'close', 'open', 'submit', 'send',
		'name', 'website', 'required', 'fields', 'marked', 'view', 'posts', 'older', 'newer', 'edit', 'out', 'up', 'sign', 'register', 'password', 'username', 'remember', 'lost',
		'powered', 'proudly', 'designed', 'archive', 'archives', 'recent', 'continue', 'reading', 'add', 'buy', 'now', 'price', 'quantity', 'subtotal', 'shipping', 'order', 'orders',
		'product', 'products', 'details', 'description', 'reviews', 'review', 'related', 'share', 'like', 'follow', 'back', 'ago', 'off', 'nothing', 'found', 'sorry',
		'hello', 'hi', 'world', 'welcome', 'thanks', 'thank', 'sample', 'uncategorized', 'just', 'another', 'site', 'best', 'get', 'started', 'learn', 'about', 'team', 'history', 'careers', 'social',
		'please', 'try', 'again', 'enter', 'keywords', 'published', 'updated', 'written', 'author', 'next', 'previous', 'read', 'search', 'home', 'cart', 'checkout',
		'deadlift', 'deadlifts', 'glutes', 'glute', 'delts', 'pushup', 'pushups', 'hiit', 'amrap', 'bmr', 'bmi', 'doms', 'rpe', 'rir', 'bcaa', 'bcaas', 'eaa', 'eaas', 'mealprep', 'gainer', 'mindset',
		'mail', 'email', 'gmail', 'newsletter',
		// Sport and fitness (1.31.0), from dev/tools/sport_src.py.
		/* sport: build_sport.py */
		'abs', 'amrap', 'barbell', 'barbells', 'bcaa', 'bcaas', 'bodybuilding', 'bouldering', 'burpee', 'burpees', 'calisthenics', 'calves',
		'cardio', 'carnitine', 'carry', 'casein', 'chinup', 'chinups', 'clean', 'cleans', 'cool-down', 'cooldown', 'creatine', 'crossfit',
		'crunch', 'crunches', 'curl', 'curls', 'deadlift', 'deadlifting', 'deadlifts', 'deload', 'deloads', 'delts', 'dropset', 'dropsets',
		'dumbbell', 'dumbbells', 'eaa', 'eaas', 'emom', 'extension', 'extensions', 'fitness', 'fly', 'flyes', 'flys', 'giant-set',
		'glutes', 'gym', 'hamstrings', 'hiit', 'isolate', 'jerk', 'kettlebell', 'kettlebells', 'kickback', 'kickbacks', 'lats', 'liss',
		'lunge', 'lunges', 'mobility', 'obliques', 'pecs', 'powerlifting', 'pre-workout', 'press', 'presses', 'preworkout', 'pulldown', 'pulldowns',
		'pullup', 'pullups', 'pushup', 'pushups', 'quads', 'raise', 'raises', 'rir', 'row', 'rows', 'rpe', 'shrug',
		'shrugs', 'situp', 'situps', 'snatch', 'spinning', 'squat', 'squats', 'stepper', 'steppers', 'stretching', 'strongman', 'superset',
		'supersets', 'swing', 'swings', 'tdee', 'thrust', 'thruster', 'thrusters', 'traps', 'tut', 'walk', 'warm-up', 'warmup',
		'weightlifting', 'wellness', 'whey', 'wod', 'workout', 'workouts',
		/* /sport */
		// 1.13.1: common English words the Serbian dictionary lists by mistake (media, person, house, document …).
		'his', 'had', 'said', 'never', 'man', 'long', 'house', 'person', 'live', 'hard', 'men', 'per', 'face', 'media', 'non', 'held', 'fine', 'total', 'june', 'sent', 'east', 'source', 'management', 'drive', 'august', 'title', 'met', 'table', 'travel', 'german', 'france', 'image', 'dance', 'learning', 'pictures', 'fish', 'trip', 'ran', 'nine', 'distance', 'smart', 'mid', 'soul', 'bag', 'host', 'garden', 'tea', 'plane', 'joint', 'vice', 'user', 'tech', 'soft', 'sub', 'medium', 'gender', 'tank', 'hat', 'blind', 'document', 'gang', 'trick', 'gate', 'sand', 'desk', 'economics', 'kings', 'vital', 'rapid', 'ratio', 'virtual', 'listing', 'piano', 'strain', 'sri', 'tent', 'slam', 'drone', 'hes', 'mint', 'genocide', 'module', 'manila', 'outs', 'herd', 'metre', 'negro', 'surfing', 'bengal', 'sip', 'edmonton', 'prosper', 'manitoba', 'atkinson', 'natal', 'tobago', 'samoa', 'demi', 'hanover', 'glover', 'dun', 'bergen', 'binder', 'melon', 'rea', 'labrador', 'rahman', 'surfer', 'tudor', 'brand', 'ice',
	),

	/*
	 * Brands and foreign first names / surnames that stay in Latin, even when a
	 * dictionary lists them (Nike, Samsung, John, Smith). Serbian names that are
	 * spelled the same (Marko, Ana, David, Martin …) are intentionally not listed.
	 */
	'brands'     => array(
		'nike', 'adidas', 'reebok', 'converse', 'vans', 'asics', 'fila', 'umbro', 'lotto', 'kappa', 'diadora',
		'champion', 'columbia', 'timberland', 'skechers', 'crocs', 'birkenstock', 'martens', 'zara', 'bershka', 'pull', 'bear', 'stradivarius',
		'uniqlo', 'primark', 'lacoste', 'tommy', 'hilfiger', 'calvin', 'klein', 'levis', 'guess', 'armani', 'gucci',
		'prada', 'versace', 'chanel', 'dior', 'hermes', 'burberry', 'balenciaga', 'fendi', 'valentino', 'moncler', 'boss', 'hugo',
		'diesel', 'replay', 'pepe', 'jeans', 'wrangler', 'napapijri', 'superdry', 'karl', 'lagerfeld', 'michael', 'kors', 'samsung',
		'apple', 'huawei', 'xiaomi', 'oneplus', 'oppo', 'realme', 'motorola', 'nokia', 'sony', 'philips', 'panasonic', 'toshiba',
		'lenovo', 'asus', 'acer', 'dell', 'msi', 'razer', 'logitech', 'corsair', 'steelseries', 'hyperx', 'jbl', 'bose',
		'sennheiser', 'beats', 'marshall', 'canon', 'nikon', 'fujifilm', 'gopro', 'garmin', 'fitbit', 'polar', 'suunto', 'amazfit',
		'dyson', 'bosch', 'siemens', 'miele', 'gorenje', 'beko', 'whirlpool', 'electrolux', 'tefal', 'rowenta', 'braun', 'delonghi',
		'krups', 'nespresso', 'bmw', 'audi', 'mercedes', 'volkswagen', 'porsche', 'toyota', 'honda', 'nissan', 'mazda',
		'hyundai', 'kia', 'renault', 'peugeot', 'citroen', 'opel', 'ford', 'chevrolet', 'jeep', 'volvo', 'skoda', 'seat',
		'fiat', 'romeo', 'dacia', 'suzuki', 'mitsubishi', 'subaru', 'lexus', 'ferrari', 'lamborghini', 'netflix', 'spotify',
		'amazon', 'ebay', 'aliexpress', 'shein', 'booking', 'airbnb', 'uber', 'bolt', 'glovo', 'wolt', 'paypal',
		'stripe', 'revolut', 'mastercard', 'western', 'union', 'moneygram', 'coca', 'cola', 'pepsi', 'fanta',
		'sprite', 'schweppes', 'redbull', 'monster', 'nescafe', 'starbucks', 'mcdonalds', 'kfc', 'king', 'subway', 'dominos', 'lindt',
		'nutella', 'ferrero', 'kinder', 'haribo', 'oreo', 'pringles', 'heineken', 'carlsberg', 'tuborg', 'budweiser', 'corona',
		'stella', 'artois', 'guinness', 'jameson', 'jack', 'daniels', 'absolut', 'microsoft', 'windows', 'office', 'outlook', 'teams',
		'excel', 'powerpoint', 'linux', 'ubuntu', 'android', 'chrome', 'firefox', 'edge', 'gmail', 'youtube',
		'whatsapp', 'messenger', 'telegram', 'snapchat', 'pinterest', 'reddit', 'tumblr', 'discord', 'twitch', 'zoom', 'skype',
		'slack', 'notion', 'canva', 'figma', 'adobe', 'photoshop', 'illustrator', 'lightroom', 'premiere', 'wordpress', 'woocommerce', 'shopify',
		'wix', 'squarespace', 'elementor', 'yoast', 'rankmath', 'cloudflare', 'godaddy', 'hostinger', 'siteground', 'bluehost', 'playstation',
		'xbox', 'nintendo', 'steam', 'fortnite', 'minecraft', 'fifa', 'pubg', 'roblox', 'barbie', 'disney', 'marvel',
		'pixar', 'dreamworks', 'warner', 'bros', 'universal', 'paramount', 'hbo', 'ikea', 'jysk', 'lidl', 'aldi', 'kaufland',
		'spar', 'mercator', 'maxi', 'idea', 'lilly', 'douglas', 'sephora', 'decathlon', 'intersport', 'sportvision', 'buzz',
		'shoes', 'deichmann',
		'scitec', 'nutrend', 'trec', 'usn', 'bsn', 'fitspo', 'prozis', 'celsius', 'gatorade', 'isostar', 'herbalife', 'coros', 'oura', 'peloton', 'precor', 'eleiko', 'kalenji', 'kipsta', 'lululemon', 'hoka', 'mizuno', 'akismet', 'mailerlite', 'sendinblue', 'brevo', 'hubspot', 'salesforce', 'zapier', 'asana', 'trivago', 'dinacard', 'klarna', 'ios', 'macos', 'imac', 'airpods', 'onedrive', 'icloud', 'capcut', 'openai', 'chatgpt', 'claude', 'gemini', 'dji', 'maserati', 'jacobs', 'doncafe', 'jagermeister', 'toblerone', 'doritos', 'activia', 'alpro', 'tesco', 'zalando', 'asos', 'notino', 'nivea', 'loreal', 'garnier', 'colgate',
		'signal', 'threads', 'bluesky', 'mastodon', 'bereal', 'kick', 'tinder', 'shazam', 'duolingo', 'waze', 'telenor', 'kupujemprodajem', 'halooglasi', 'polovniautomobili',
	),

	/*
	 * Apps and online services. Their case forms stay in the same script as the name
	 * (na Viberu, WhatsAppom, Viber-u). With "App names: Cyrillic by pronunciation"
	 * they are written as pronounced: Viber → Вајбер, na Viberu → на Вајберу.
	 */
	'apps'       => array(
		'viber'     => 'вајбер',
		'whatsapp'  => 'вотсап',
		'telegram'  => 'телеграм',
		'signal'    => 'сигнал',
		'messenger' => 'месинџер',
		'instagram' => 'инстаграм',
		'facebook'  => 'фејсбук',
		'threads'   => 'тредс',
		'tiktok'    => 'тикток',
		'youtube'   => 'јутјуб',
		'twitter'   => 'твитер',
		'snapchat'  => 'снепчет',
		'linkedin'  => 'линкедин',
		'pinterest' => 'пинтерест',
		'reddit'    => 'редит',
		'tumblr'    => 'тамблер',
		'discord'   => 'дискорд',
		'twitch'    => 'твич',
		'zoom'      => 'зум',
		'skype'     => 'скајп',
		'bluesky'   => 'блускај',
		'mastodon'  => 'мастодон',
		'kick'      => 'кик',
		'tinder'    => 'тиндер',
		'shazam'    => 'шазам',
		'duolingo'  => 'дуолинго',
		'waze'      => 'вејз',
		'netflix'   => 'нетфликс',
		'spotify'   => 'спотифај',
		'uber'      => 'убер',
		'glovo'     => 'глово',
		'wolt'      => 'волт',
		'bolt'      => 'болт',
		'airbnb'    => 'ербиенби',
		'paypal'    => 'пејпал',
		'revolut'   => 'револут',
		'canva'     => 'канва',
	),

	/*
	 * App names that are also ordinary Serbian words (telegram = a message, signal).
	 * Written in lower case inside a sentence they are ordinary words and are transliterated.
	 */
	'app_words'  => array( 'telegram', 'signal' ),

	/*
	 * Built-in whole-word exceptions (latin => cyrillic, lowercase). Yours (Dictionary) win over these.
	 */
	'exceptions' => array(
		'max'  => 'макс',
		'maks' => 'макс',
	),

	'names'      => array(
		'john', 'james', 'michael', 'william', 'richard', 'joseph', 'thomas', 'charles', 'christopher', 'matthew', 'anthony', 'donald',
		'steven', 'paul', 'andrew', 'joshua', 'kenneth', 'brian', 'george', 'timothy', 'ronald', 'edward', 'jason',
		'jeffrey', 'ryan', 'jacob', 'gary', 'nicholas', 'eric', 'jonathan', 'stephen', 'larry', 'justin', 'scott', 'brandon',
		'benjamin', 'samuel', 'gregory', 'frank', 'alexander', 'raymond', 'patrick', 'jack', 'dennis', 'jerry', 'tyler', 'aaron',
		'jose', 'henry', 'douglas', 'peter', 'nathan', 'zachary', 'kyle', 'walter', 'harold', 'jeremy', 'ethan', 'carl',
		'keith', 'roger', 'gerald', 'christian', 'terry', 'sean', 'arthur', 'austin', 'noah', 'lawrence', 'jesse', 'joe',
		'bryan', 'billy', 'dylan', 'bruce', 'willie', 'juan', 'logan', 'wayne', 'ralph',
		'roy', 'eugene', 'randy', 'vincent', 'russell', 'louis', 'philip', 'bobby', 'johnny', 'bradley', 'mary', 'patricia',
		'jennifer', 'elizabeth', 'susan', 'jessica', 'sarah', 'karen', 'nancy', 'lisa', 'betty', 'margaret',
		'ashley', 'kimberly', 'emily', 'donna', 'michelle', 'dorothy', 'carol', 'amanda', 'melissa', 'deborah', 'stephanie',
		'rebecca', 'sharon', 'cynthia', 'kathleen', 'amy', 'shirley', 'helen', 'brenda', 'pamela', 'nicole',
		'emma', 'samantha', 'katherine', 'christine', 'debra', 'rachel', 'catherine', 'carolyn', 'janet', 'heather', 'diane', 'julie',
		'joyce', 'victoria', 'kelly', 'christina', 'lauren', 'joan', 'evelyn', 'olivia', 'judith', 'megan', 'cheryl', 'martha',
		'frances', 'hannah', 'jacqueline', 'ann', 'gloria', 'jean', 'kathryn', 'alice', 'teresa', 'janice', 		'madison', 'grace', 'judy', 'abigail', 'marie', 'denise', 'beverly', 'amber', 'theresa', 'marilyn', 'danielle', 'brittany',
		'natalie', 'sophia', 'isabella', 'alexis', 'kayla', 'charlotte', 'smith', 'johnson', 'williams', 'brown', 'jones',
		'garcia', 'miller', 'davis', 'rodriguez', 'martinez', 'hernandez', 'lopez', 'gonzalez', 'wilson', 'anderson', 'taylor', 'moore',
		'jackson', 'thompson', 'harris', 'clark', 'lewis', 'robinson', 'walker', 'allen', 'wright', 'adams', 'baker', 'nelson',
		'carter', 'mitchell', 'roberts', 'turner', 'phillips', 'campbell', 'parker', 'evans', 'edwards', 'collins', 'stewart', 'morris',
		'murphy', 'rogers', 'morgan', 'cooper', 'peterson', 'reed', 'bailey', 'howard', 'cox', 'richardson', 'watson', 'brooks',
		'bennett', 'hughes', 'sanders', 'myers', 'foster',
	),
);
