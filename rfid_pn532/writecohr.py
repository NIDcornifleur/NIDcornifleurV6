import binascii
import sys

import Adafruit_PN532 as PN532

import mcpi_data

try:
    input = raw_input
except NameError:
    pass


# PN532 configuration  pour un  Raspberry Pi:
CS   = 18
MOSI = 23
MISO = 24
SCLK = 25

CARD_KEY = [0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF]


pn532 = PN532.PN532(cs=CS, sclk=SCLK, mosi=MOSI, miso=MISO)
pn532.begin()
pn532.SAM_configuration()

# Step 1, wait for card to be present.
print('Club Ornithologie du Haut-Richelieu. Par Romeo St-Cyr')
print('')
print('== ETAPE 1 =========================')
print('Placez le tag pour son inscription...')
uid = pn532.read_passive_target()
while uid is None:
    uid = pn532.read_passive_target()
print('')
print('Affichage du tag: UID: 0x{0}'.format(binascii.hexlify(uid)))
print('')
print('==============================================================')
print('NE PAS ENLEVER LE TAG AVANT LA FIN DE SON INSCRIPTION!')
print('==============================================================')
print('')

# Step 2, pick a block type.
print('== ETAPE  2 =========================')
print('Maintenant, trouvez le numero correspondant au nom du nichoir')
block_choice = None
while block_choice is None:
    print('')
    print('Inscrivez L pour avoir la liste et inscrivez le numero correspondant')
    print('')
    choice = input('Entez le choix (L ou numero #): ')
    print('')
    if choice.lower() == 'l':
        # Print block numbers and names.
        print('Number\tBlock name')
        print('------\t----------')
        for i, b in enumerate(mcpi_data.BLOCKS):
            block_name, block_id = b
            print('{0:>6}\t{1}'.format(i, block_name))
    else:
        # Assume a number must have been entered.
        try:
            block_choice = int(choice)
        except ValueError:
            # Something other than a number was entered.  Try again.
            print('Erreur, mauvais numero')
            continue
        # Check choice is within bounds of block numbers.
        if not (0 <= block_choice < len(mcpi_data.BLOCKS)):
            print('Erreur, le numero doit etre entre 0 to {0}.'.format(len(mcpi_data.BLOCKS)-1))
            continue
# Block was chosen, look up its name and ID.
block_name, block_id = mcpi_data.BLOCKS[block_choice]
print('Vous avez choisi le numero: {0}'.format(block_name))
print('')

# Get the block subtype if it has any available.
subtype_choice = None
if block_name in mcpi_data.SUBTYPES:
    print('Now pick a subtype for the block.')
    print('')
    print('Number\tSubtype')
    print('------\t-------')
    # Print all the subtypes for this block.
    block_subtypes = mcpi_data.SUBTYPES[block_name]
    for subtype_id, subtype_name in block_subtypes.items():
        print('{0:>6}\t{1}'.format(subtype_id, subtype_name))
    # Get a subtype id from the user.
    while subtype_choice is None:
        print('')
        try:
            subtype_choice = int(input('Enter subtype number: '))
        except ValueError:
            # Something other than a number was entered.  Try again.
            print('Error! Unrecognized subtype number.')
            continue
        if subtype_id not in block_subtypes:
            print('Error! Subtype number must be one shown above!')
            continue
if subtype_choice is not None:
    print('You also chose the subtype: {0}'.format(block_subtypes[subtype_choice]))
    print('')

# Confirm writing the block type.
print('== ETAPE 3 =========================')
print('Confirmez que vous avez bien inscrit sur le tag:')
print('Block: {0}'.format(block_name))
if subtype_choice is not None:
    print('Subtype: {0}'.format(block_subtypes[subtype_choice]))
print('')
choice = input('CONFIRMEZ ! (Y ou N)? ')
if choice.lower() != 'y' and choice.lower() != 'yes':
    print('Aborted!')
    sys.exit(0)
print('Inscription du tag en cour, ne pas enlever le tag')

# Write the card!
# First authenticate block 4.
if not pn532.mifare_classic_authenticate_block(uid, 4, PN532.MIFARE_CMD_AUTH_B,
                                               CARD_KEY):
    print('Erreur authentification du tag')
    sys.exit(-1)
# Next build the data to write to the card.
# Format is as follows:
# - Bytes 0-3 are a header with ASCII value 'MCPI'
# - Byte 4 is the block ID byte
# - Byte 5 is 0 if block has no subtype or 1 if block has a subtype
# - Byte 6 is the subtype byte (optional, only if byte 5 is 1)
data = bytearray(16)
data[0:4] = b'MCPI'  # Header 'MCPI'
data[4]   = block_id & 0xFF
if subtype_choice is not None:
    data[5] = 1
    data[6] = subtype_choice & 0xFF
# Finally write the card.
if not pn532.mifare_classic_write_block(4, data):
    print('Erreur inscription sur le tag')
    sys.exit(-1)
print('LE TAG EST MAINTENANT ACTIVE, VOUS POUVEZ LE RETIRER')

