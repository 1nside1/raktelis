<?php

/*
 * The demo catalog. The games are real, but prices, sales and sellers are made up.
 *
 * Money is in euro cents. "steam" is the Steam app id, used for the cover image.
 * One listing: [platform, region, cheapest price, sold count, stock].
 * Stock is optional: 0 means sold out, and 1 means one key is left.
 */

$game = fn (string $title, ?int $steam, string $genre, string $developer, string $publisher, string $released, int $listPrice, string $description, array $listings, string $aliases = '') => [
    'type' => 'game', 'title' => $title, 'steam' => $steam, 'genre' => $genre, 'developer' => $developer, 'publisher' => $publisher,
    'released' => $released, 'list_price' => $listPrice, 'description' => $description, 'listings' => $listings, 'aliases' => $aliases,
];

// Gift cards and top-ups have no genre, developer or release date. They are never "discounted".
$card = fn (string $type, string $title, string $description, array $listings, string $aliases = '') => [
    'type' => $type, 'title' => $title, 'steam' => null, 'genre' => null, 'developer' => null, 'publisher' => null,
    'released' => null, 'list_price' => null, 'description' => $description, 'listings' => $listings, 'aliases' => $aliases,
];

return [
    // Other names people search for.
    'platform_aliases' => ['PSN' => 'playstation', 'Nintendo' => 'switch'],

    'sellers' => [
        // name, rating, sales, verified
        ['Pixel Harbor', 9.83, 184200, true],
        ['KeyNest', 9.71, 96400, true],
        ['Amber Games', 9.64, 71350, true],
        ['Northern Loot', 9.88, 210900, true],
        ['QuestCrate', 9.42, 38700, true],
        ['Baltic Keys', 9.79, 122500, true],
        ['Lucky Dungeon', 9.18, 15400, false],
        ['Storm Vault', 9.55, 54800, true],
        ['Second Player', 8.97, 8200, false],
        ['Moonlit Arcade', 9.36, 27100, true],
    ],

    'products' => [
        $game('Minecraft: Java & Bedrock Edition', null, 'Adventure', 'Mojang Studios', 'Xbox Game Studios', '2011-11-18', 2999, 'Explore endless block worlds, build anything you imagine and survive the night, alone or with friends.', [
            ['Windows Store', 'Global', 1174, 9800], ['Windows Store', 'Europe', 1239, 6100], ['Xbox Live', 'Europe', 1307, 4300],
        ], 'mc'),
        $game('Grand Theft Auto V', 271590, 'Action', 'Rockstar North', 'Rockstar Games', '2015-04-14', 2998, 'Three very different criminals plan daring heists across the city of Los Santos.', [
            ['Rockstar Games Launcher', 'Global', 983, 9900], ['Steam', 'Europe', 1249, 5200], ['Xbox Live', 'United States', 1420, 2100],
        ], 'gta 5, gta v, gta5'),
        $game('Red Dead Redemption 2', 1174180, 'Action', 'Rockstar Games', 'Rockstar Games', '2019-12-05', 5999, 'Outlaw Arthur Morgan and his gang run from the law through the last days of the Wild West.', [
            ['Rockstar Games Launcher', 'Global', 1235, 9100], ['Steam', 'Global', 1599, 7400], ['Xbox Live', 'Turkey', 1120, 1300],
        ], 'rdr2, rdr 2'),
        $game('Cyberpunk 2077', 1091500, 'RPG', 'CD PROJEKT RED', 'CD PROJEKT RED', '2020-12-10', 5999, 'Become a mercenary in Night City, a dangerous place obsessed with power and body modification.', [
            ['GOG', 'Global', 2149, 8300], ['Steam', 'Global', 2390, 7900], ['PSN', 'Europe', 2675, 1900],
        ], 'cp2077'),
        $game('Elden Ring', 1245620, 'RPG', 'FromSoftware', 'Bandai Namco', '2022-02-25', 5999, 'Cross the vast Lands Between, face towering bosses and become the Elden Lord.', [
            ['Steam', 'Europe', 2943, 8900], ['Steam', 'Global', 3199, 6600], ['Xbox Live', 'Global', 3450, 1700, 0],
        ]),
        $game('Baldur\'s Gate 3', 1086940, 'RPG', 'Larian Studios', 'Larian Studios', '2023-08-03', 5999, 'Gather your party and return to the Forgotten Realms in a tale of friendship, betrayal and dice rolls.', [
            ['Steam', 'Global', 3890, 7700], ['GOG', 'Global', 4015, 2500],
        ], 'bg3'),
        $game('The Witcher 3: Wild Hunt', 292030, 'RPG', 'CD PROJEKT RED', 'CD PROJEKT RED', '2015-05-18', 2999, 'Monster hunter Geralt searches a war-torn world for the child of prophecy.', [
            ['GOG', 'Global', 519, 8800], ['Steam', 'Europe', 749, 4900], ['Xbox Live', 'Turkey', 430, 1600],
        ], 'witcher 3'),
        $game('Terraria', 105600, 'Adventure', 'Re-Logic', 'Re-Logic', '2011-05-16', 975, 'Dig, fight, explore and build in a 2D world full of treasure and monsters.', [
            ['Steam', 'Global', 370, 8500], ['Xbox Live', 'Europe', 495, 900],
        ]),
        $game('Stardew Valley', 413150, 'Simulation', 'ConcernedApe', 'ConcernedApe', '2016-02-26', 1399, 'Turn your grandfather\'s overgrown farm into a new life in a friendly valley.', [
            ['Steam', 'Global', 799, 7200], ['Nintendo', 'Europe', 1045, 2300],
        ]),
        $game('Hollow Knight', 367520, 'Indie', 'Team Cherry', 'Team Cherry', '2017-02-24', 1479, 'Descend into a ruined insect kingdom in a hand-drawn action adventure.', [
            ['Steam', 'Global', 612, 6400], ['Nintendo', 'United States', 830, 1100],
        ]),
        $game('Hades', 1145360, 'Indie', 'Supergiant Games', 'Supergiant Games', '2020-09-17', 2450, 'Fight your way out of the Greek underworld, one escape attempt at a time.', [
            ['Steam', 'Global', 934, 5900], ['Nintendo', 'Europe', 1240, 1400],
        ]),
        $game('Hades II', 1145350, 'Indie', 'Supergiant Games', 'Supergiant Games', '2025-09-25', 2899, 'The Princess of the Underworld uses dark magic against the Titan of Time.', [
            ['Steam', 'Global', 2120, 6200],
        ], 'hades 2'),
        $game('Sekiro: Shadows Die Twice', 814380, 'Action', 'FromSoftware', 'Activision', '2019-03-21', 5999, 'A one-armed warrior seeks revenge and his kidnapped lord in Sengoku Japan.', [
            ['Steam', 'Europe', 2785, 3900],
        ]),
        $game('Dark Souls III', 374320, 'RPG', 'FromSoftware', 'Bandai Namco', '2016-04-11', 5999, 'The fires are fading. Rise as an Unkindled and face the Lords of Cinder.', [
            ['Steam', 'Global', 1480, 5100], ['Xbox Live', 'Global', 1610, 800],
        ], 'dark souls 3, ds3'),
        $game('Dark Souls: Remastered', 570940, 'RPG', 'FromSoftware', 'Bandai Namco', '2018-05-23', 3999, 'The game that started it all, with sharper graphics and smoother combat.', [
            ['Steam', 'Global', 1765, 2900], ['Xbox Live', 'Global', 365, 2600],
        ]),
        $game('Fallout 4', 377160, 'RPG', 'Bethesda Game Studios', 'Bethesda Softworks', '2015-11-09', 1999, 'Leave Vault 111 and rebuild life in the ruins of Boston.', [
            ['Steam', 'Global', 545, 6800], ['GOG', 'Global', 690, 1200],
        ]),
        $game('Fallout: New Vegas', 22380, 'RPG', 'Obsidian Entertainment', 'Bethesda Softworks', '2010-10-19', 999, 'A courier left for dead decides who will rule the Mojave Desert.', [
            ['Steam', 'Europe', 278, 5600],
        ]),
        $game('The Elder Scrolls V: Skyrim Special Edition', 489830, 'RPG', 'Bethesda Game Studios', 'Bethesda Softworks', '2016-10-27', 3999, 'Dragons have returned to Skyrim, and only the Dragonborn can stop them.', [
            ['Steam', 'Global', 759, 7600], ['Xbox Live', 'United States', 980, 1500],
        ]),
        $game('Starfield', 1716740, 'RPG', 'Bethesda Game Studios', 'Bethesda Softworks', '2023-09-05', 6999, 'Build a ship, choose a crew and search the stars for humanity\'s greatest mystery.', [
            ['Steam', 'Global', 3140, 2700], ['Xbox Live', 'Europe', 3395, 1000, 0],
        ]),
        $game('DOOM Eternal', 782330, 'Shooter', 'id Software', 'Bethesda Softworks', '2020-03-19', 3999, 'Hell has invaded Earth. Rip and tear through demons at full speed.', [
            ['Steam', 'Global', 611, 6000], ['Xbox Live', 'Global', 780, 1100],
        ]),
        $game('DOOM', 379720, 'Shooter', 'id Software', 'Bethesda Softworks', '2016-05-12', 1999, 'Fast, brutal combat against the armies of Hell on Mars.', [
            ['Steam', 'Global', 339, 4600],
        ], 'doom 2016'),
        $game('Resident Evil Village', 1196590, 'Horror', 'CAPCOM', 'CAPCOM', '2021-05-06', 3999, 'Ethan Winters searches for his daughter in a snowy village ruled by monsters.', [
            ['Steam', 'Europe', 685, 5800], ['PSN', 'Europe', 1090, 900],
        ], 'resident evil 8, re8'),
        $game('Resident Evil 4', 2050650, 'Horror', 'CAPCOM', 'CAPCOM', '2023-03-23', 3999, 'Leon Kennedy is sent to rescue the president\'s daughter from a sinister cult.', [
            ['Steam', 'Global', 1389, 6300], ['Xbox Live', 'Europe', 1745, 1200],
        ], 're4'),
        $game('Resident Evil 2', 883710, 'Horror', 'CAPCOM', 'CAPCOM', '2019-01-24', 3999, 'Two survivors try to escape a city overrun by zombies.', [
            ['Steam', 'Global', 942, 4400],
        ], 're2'),
        $game('Monster Hunter: World', 582010, 'Action', 'CAPCOM', 'CAPCOM', '2018-08-09', 2999, 'Track and hunt huge monsters in living ecosystems, alone or with three friends.', [
            ['Steam', 'Global', 880, 5000],
        ]),
        $game('Forza Horizon 5', 1551360, 'Racing', 'Playground Games', 'Xbox Game Studios', '2021-11-08', 5999, 'Race hundreds of cars across the open roads, deserts and jungles of Mexico.', [
            ['Steam', 'Global', 2875, 5300], ['Xbox Live', 'Global', 2540, 3100],
        ], 'fh5'),
        $game('Assetto Corsa', 244210, 'Racing', 'Kunos Simulazioni', '505 Games', '2014-12-19', 1999, 'A realistic driving simulator with laser-scanned tracks.', [
            ['Steam', 'Global', 339, 6900],
        ]),
        $game('Euro Truck Simulator 2', 227300, 'Simulation', 'SCS Software', 'SCS Software', '2012-10-18', 1999, 'Haul cargo across Europe and build your own trucking company.', [
            ['Steam', 'Global', 459, 7300], ['Steam', 'Europe', 415, 3600],
        ], 'ets2, ets 2'),
        $game('Farming Simulator 25', 2300320, 'Simulation', 'GIANTS Software', 'GIANTS Software', '2024-11-12', 4999, 'Grow crops, raise animals and expand your farm with real machines.', [
            ['Steam', 'Global', 1518, 6500], ['Xbox Live', 'Europe', 2260, 700],
        ], 'fs25'),
        $game('Cities: Skylines', 255710, 'Simulation', 'Colossal Order', 'Paradox Interactive', '2015-03-10', 2799, 'Plan roads, power and districts, and keep a growing city happy.', [
            ['Steam', 'Global', 389, 4700],
        ]),
        $game('Sid Meier\'s Civilization VI', 289070, 'Strategy', 'Firaxis Games', '2K', '2016-10-20', 5999, 'Lead a civilization from the Stone Age to the stars.', [
            ['Steam', 'Global', 291, 7100], ['Nintendo', 'United States', 870, 600],
        ], 'civ 6, civilization 6'),
        $game('Age of Empires IV', 1466860, 'Strategy', 'Relic Entertainment', 'Xbox Game Studios', '2021-10-28', 3999, 'Command armies through famous battles of the Middle Ages.', [
            ['Steam', 'Global', 1655, 3000], ['Windows Store', 'Global', 1490, 1200],
        ], 'aoe4, age of empires 4'),
        $game('Age of Empires II: Definitive Edition', 813780, 'Strategy', 'Forgotten Empires', 'Xbox Game Studios', '2019-11-14', 1999, 'The classic strategy game with new graphics, campaigns and civilizations.', [
            ['Steam', 'Global', 675, 4200],
        ], 'aoe2, age of empires 2'),
        $game('RimWorld', 294100, 'Strategy', 'Ludeon Studios', 'Ludeon Studios', '2018-10-17', 3199, 'Manage a colony of shipwreck survivors on a distant world.', [
            ['Steam', 'Global', 2410, 3500],
        ]),
        $game('Subnautica', 264710, 'Survival', 'Unknown Worlds', 'Unknown Worlds', '2018-01-23', 2999, 'Crash-land on an ocean planet and dive deeper to survive.', [
            ['Steam', 'Global', 1175, 4800],
        ]),
        $game('Sons Of The Forest', 1326470, 'Survival', 'Endnight Games', 'Newnight', '2024-02-22', 2899, 'Search a remote island for a missing billionaire, and try not to be eaten.', [
            ['Steam', 'Global', 1720, 4500],
        ]),
        $game('Rust', 252490, 'Survival', 'Facepunch Studios', 'Facepunch Studios', '2018-02-08', 3999, 'Survive the wilderness, the weather and, above all, the other players.', [
            ['Steam', 'Global', 2230, 5500], ['Steam', 'Europe', 2085, 2400],
        ]),
        $game('Valheim', 892970, 'Survival', 'Iron Gate AB', 'Coffee Stain Publishing', '2021-02-02', 1950, 'Build, sail and battle through a Viking afterlife with up to ten players.', [
            ['Steam', 'Global', 1065, 4900],
        ]),
        $game('Palworld', 1623730, 'Survival', 'Pocketpair', 'Pocketpair', '2024-01-19', 2899, 'Catch strange creatures and put them to work in your base.', [
            ['Steam', 'Global', 1890, 5700],
        ]),
        $game('Enshrouded', 1203620, 'Survival', 'Keen Games', 'Keen Games', '2024-01-24', 2999, 'Explore a kingdom lost in fog, and carve your own home out of the land.', [
            ['Steam', 'Global', 1729, 6700],
        ]),
        $game('Ready or Not', 1144200, 'Shooter', 'VOID Interactive', 'VOID Interactive', '2023-12-13', 4999, 'Lead a police tactical team through tense, realistic missions.', [
            ['Steam', 'Global', 1341, 7000], ['Xbox Live', 'United States', 2690, 500, 1],
        ]),
        $game('Tom Clancy\'s Rainbow Six Siege', 359550, 'Shooter', 'Ubisoft Montreal', 'Ubisoft', '2015-12-01', 1999, 'Attack or defend in five-against-five matches where every wall can break.', [
            ['Ubisoft Connect', 'Europe', 720, 4000],
        ], 'r6, rainbow 6'),
        $game('PAYDAY 2', 218620, 'Shooter', 'OVERKILL', 'Starbreeze Publishing', '2013-08-13', 999, 'Put on a mask and pull off elaborate heists with a crew of four.', [
            ['Steam', 'Global', 189, 6600],
        ]),
        $game('God of War', 1593500, 'Action', 'Santa Monica Studio', 'PlayStation Publishing', '2022-01-14', 4999, 'Kratos and his son travel through the harsh world of Norse myth.', [
            ['Steam', 'Global', 1610, 5400], ['PSN', 'United States', 1380, 1300],
        ], 'gow'),
        $game('Marvel\'s Spider-Man Remastered', 1817070, 'Action', 'Insomniac Games', 'PlayStation Publishing', '2022-08-12', 5999, 'Swing across New York as an experienced Peter Parker.', [
            ['Steam', 'Global', 2465, 4100],
        ], 'spiderman'),
        $game('The Last of Us Part I', 1888930, 'Action', 'Naughty Dog', 'PlayStation Publishing', '2023-03-28', 5999, 'Joel and Ellie cross a ruined America in an emotional fight to survive.', [
            ['Steam', 'Global', 2735, 3300], ['PSN', 'Europe', 3120, 1000],
        ], 'tlou'),
        $game('Detroit: Become Human', 1222140, 'Adventure', 'Quantic Dream', 'Quantic Dream', '2020-06-18', 3999, 'Three androids, hundreds of choices and many possible endings.', [
            ['Steam', 'Global', 520, 6950],
        ]),
        $game('Hogwarts Legacy', 990080, 'RPG', 'Avalanche Software', 'Warner Bros. Games', '2023-02-10', 5999, 'Live as a student at Hogwarts in the 1800s and uncover a hidden secret.', [
            ['Steam', 'Global', 1045, 7500], ['Xbox Live', 'Turkey', 1210, 1400], ['Nintendo', 'Europe', 2380, 750, 1],
        ], 'harry potter'),
        $game('Batman: Arkham Knight', 208650, 'Action', 'Rocksteady Studios', 'Warner Bros. Games', '2015-06-23', 1999, 'Batman faces Scarecrow and drives the Batmobile in the finale of the Arkham series.', [
            ['Steam', 'Global', 376, 5250],
        ]),
        $game('Mortal Kombat 11', 976310, 'Fighting', 'NetherRealm Studios', 'Warner Bros. Games', '2019-04-23', 4999, 'Classic fighters, brutal finishing moves and a story that bends time.', [
            ['Steam', 'Global', 485, 4350, 0], ['Xbox Live', 'Global', 540, 1050],
        ], 'mk11'),
        $game('Tekken 8', 1778820, 'Fighting', 'Bandai Namco Studios', 'Bandai Namco', '2024-01-25', 6999, 'The Mishima family feud continues with heavy-hitting next-generation fights.', [
            ['Steam', 'Europe', 2560, 2800],
        ]),
        $game('It Takes Two', 1426210, 'Adventure', 'Hazelight', 'Electronic Arts', '2021-03-26', 3999, 'A couple turned into dolls must work together. Made only for two players.', [
            ['EA App', 'Global', 899, 6150], ['Steam', 'Europe', 1180, 3400],
        ]),
        $game('Human Fall Flat', 477160, 'Indie', 'No Brakes Games', 'Curve Games', '2016-07-22', 1999, 'Wobble through dreamlike puzzles, alone or with up to eight players.', [
            ['Steam', 'Global', 98, 6850],
        ]),
        $game('Cuphead', 268910, 'Indie', 'Studio MDHR', 'Studio MDHR', '2017-09-29', 1999, 'Tough boss fights drawn like a 1930s cartoon.', [
            ['Steam', 'Global', 1295, 3700], ['Xbox Live', 'United States', 1130, 650],
        ]),
        $game('Vampire Survivors', 1794680, 'Indie', 'poncle', 'poncle', '2022-10-20', 499, 'Mow down thousands of night creatures and survive until dawn.', [
            ['Steam', 'Global', 310, 4050],
        ]),
        $game('Dying Light', 239140, 'Horror', 'Techland', 'Techland', '2015-01-26', 1999, 'Run across rooftops by day, and hide from the infected at night.', [
            ['Steam', 'Global', 360, 5150],
        ]),
        $game('ULTRAKILL', 1229490, 'Shooter', 'Arsi "Hakita" Patala', 'New Blood Interactive', '2020-09-03', 2499, 'An ultra-violent, ultra-fast shooter in the depths of Hell.', [
            ['Steam', 'Global', 1575, 3200],
        ]),
        $game('Persona 5 Royal', 1687950, 'RPG', 'ATLUS', 'SEGA', '2022-10-20', 5999, 'Students by day and phantom thieves by night, out to change corrupt hearts.', [
            ['Steam', 'Europe', 1830, 3800],
        ], 'p5r'),
        $game('Sea of Thieves', 1172620, 'Adventure', 'Rare', 'Xbox Game Studios', '2020-06-03', 3999, 'Sail, fight and hunt for treasure in a shared pirate world.', [
            ['Steam', 'Global', 1690, 4150], ['Xbox Live', 'Global', 1540, 1850],
        ]),

        $card('gift_card', 'Steam Gift Card 10 EUR', 'Adds 10 euros to a Steam wallet with the euro currency.', [['Steam', 'Europe', 1064, 6350]], 'steam wallet'),
        $card('gift_card', 'Steam Gift Card 20 EUR', 'Adds 20 euros to a Steam wallet with the euro currency.', [['Steam', 'Europe', 2080, 7950]], 'steam wallet'),
        $card('gift_card', 'Steam Gift Card 50 EUR', 'Adds 50 euros to a Steam wallet with the euro currency.', [['Steam', 'Europe', 5145, 3450]], 'steam wallet'),
        $card('gift_card', 'PlayStation Store Card 20 USD', 'Adds 20 dollars to a PlayStation account from the United States.', [['PSN', 'United States', 1944, 7350]], 'psn, ps4, ps5'),
        $card('gift_card', 'Xbox Gift Card 25 EUR', 'Adds 25 euros to a Microsoft account for games and add-ons.', [['Xbox Live', 'Europe', 2460, 4250]]),
        $card('gift_card', 'Nintendo eShop Card 25 EUR', 'Adds 25 euros to a Nintendo account from Europe.', [['Nintendo', 'Europe', 2535, 3550]], 'switch'),
        $card('top_up', 'Roblox 800 Robux', 'Adds 800 Robux to a Roblox account.', [['Roblox', 'Global', 897, 9300]]),
        $card('top_up', 'Roblox 2000 Robux', 'Adds 2000 Robux to a Roblox account.', [['Roblox', 'Global', 1943, 8100]]),
        $card('top_up', 'Minecraft Minecoins 1720 Coins', 'Coins for skins, textures and worlds in the Minecraft Marketplace.', [['Xbox Live', 'Global', 800, 5350]]),
        $card('top_up', 'Fortnite 2800 V-Bucks', 'V-Bucks for outfits and the Battle Pass in Fortnite.', [['Xbox Live', 'United States', 1785, 6050]], 'vbucks'),
    ],
];
