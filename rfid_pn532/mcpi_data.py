# -*- coding: utf-8 -*-
# EXEMPLE : la vraie liste des nichoirs n'est pas publiée.
# Version de la liste des nichoirs : la changer à chaque ajout (date du jour, AAAA-MM-JJ).
DB_VERSION = "2026-12-21"

BLOCKS = [
('NIDcornifleur'   , 0),
('exemHIBI-1'      , 1),
('exemHIBI-2'      , 2),
('exemCRAM-1'      , 3),
]









SUBTYPES = {
    'Stone': {
        0: 'White',
        1: 'Orange',
        2: 'Magenta',
        3: 'Light Blue',
        4: 'Yellow',
        5: 'Lime',
        6: 'Pink',
        7: 'Grey',
        8: 'Light grey',
        9: 'Cyan',
        10: 'Purple',
        11: 'Blue',
        12: 'Brown',
        13: 'Green',
        14: 'Red',
        15: 'Black'
    },
    'Wood': {
        0: 'Oak',
        1: 'Spruce',
        2: 'Birch'
    },
    'Sapling': {
        0: 'Oak',
        1: 'Spruce',
        2: 'Birch'
    },
    'Grass, tall': {
        0: 'Shrub',
        1: 'Grass',
        2: 'Fern'
    },
    'Torch': {
        1: 'Pointing east',
        2: 'Pointing west',
        3: 'Pointing south',
        4: 'Pointing north',
        5: 'Facing up'
    },
    'Stone, brick': {
        0: 'Stone brick',
        1: 'Mossy stone brick',
        2: 'Cracked stone brick',
        3: 'Chiseled stone brick'
    },
    'Stone slab': {
        0: 'Stone',
        1: 'Sandstone',
        2: 'Wooden',
        3: 'Cobblestone',
        4: 'Brick',
        5: 'Stone Brick'
    },
    'Stone slab, double': {
        0: 'Stone',
        1: 'Sandstone',
        2: 'Wooden',
        3: 'Cobblestone',
        4: 'Brick',
        5: 'Stone Brick'
    },
    'TNT': { 
        0: 'Inactive',
        1: 'Ready to explode'
    },
    'Leaves': {
        1: 'Oak leaves',
        2: 'Spruce leaves',
        3: 'Birch leaves'
    },
    'Sandstone': {
        0: 'Sandstone',
        1: 'Chiseled sandstone',
        2: 'Smooth sandstone'
    },
    'Stairs, wood': {
        0: 'Ascending east',
        1: 'Ascending west',
        2: 'Ascending south',
        3: 'Ascending north',
        4: 'Ascending east (upside down)',
        5: 'Ascending west (upside down)',
        6: 'Ascending south (upside down)',
        7: 'Ascending north (upside down)'
    },
    'Stairs, cobblestone': {
        0: 'Ascending east',
        1: 'Ascending west',
        2: 'Ascending south',
        3: 'Ascending north',
        4: 'Ascending east (upside down)',
        5: 'Ascending west (upside down)',
        6: 'Ascending south (upside down)',
        7: 'Ascending north (upside down)'
    },
    'Ladder': {
        2: 'Facing north',
        3: 'Facing south',
        4: 'Facing west',
        5: 'Facing east'
    },
    'Chest': {
        2: 'Facing north',
        3: 'Facing south',
        4: 'Facing west',
        5: 'Facing east'
    },
    'Furnace, inactive': {
        2: 'Facing north',
        3: 'Facing south',
        4: 'Facing west',
        5: 'Facing east'
    },
    'Furnace, active': {
        2: 'Facing north',
        3: 'Facing south',
        4: 'Facing west',
        5: 'Facing east'
    },
    'Water, stationary': {
        0: 'Level 0 (highest)',
        1: 'Level 1',
        2: 'Level 2',
        3: 'Level 3',
        4: 'Level 4',
        5: 'Level 5',
        6: 'Level 6',
        7: 'Level 7 (lowest)'
    },
    'Lava, stationary': {
        0: 'Level 0 (highest)',
        1: 'Level 1',
        2: 'Level 2',
        3: 'Level 3',
        4: 'Level 4',
        5: 'Level 5',
        6: 'Level 6',
        7: 'Level 7 (lowest)'
    },
    'Nether reactor core': {
        0: 'Unused',
        1: 'Active',
        2: 'Stopped / used up'
    }
}

