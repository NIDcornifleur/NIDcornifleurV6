import binascii
import socket
import time

import Adafruit_PN532 as PN532
import mcpi.minecraft as minecraft

import mcpi_data


# PN532 configuration for a Raspberry Pi:
CS   = 18
MOSI = 23
MISO = 24
SCLK = 25

CARD_KEY = [0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF]

MAX_UPDATE_SEC = 0.5


def create_block(mc, block_id, subtype=None):
    """Build a block with the specified id and subtype under the player in the
    Minecraft world.  Subtype is optional and can be specified as None to use
    the default subtype for the block.
    """
    ptx, pty, ptz = mc.player.getTilePos()
    px, py, pz = mc.player.getPos()
    if subtype is None:
        mc.setBlock(ptx, pty, ptz, block_id)
    else:
        mc.setBlock(ptx, pty, ptz, block_id, subtype)
    mc.player.setPos(px, py+1, pz)


mc = None

# Create and initialize an instance of the PN532 class.
pn532 = PN532.PN532(cs=CS, sclk=SCLK, mosi=MOSI, miso=MISO)
pn532.begin()
pn532.SAM_configuration()

print('Programme de lecture du NIDcornifleur - eCOHRnifleur. Par Romeo St-Cyr')
print('')
# print('En attente du tag')
while True:
    # Wait for a card to be available.
    uid = pn532.read_passive_target()
    # Try again if no card found.
    if uid is None:
        continue
    # Found a card, now try to read block 4 to detect the block type.
  #   print(' tag !:  UID 0x{0}'.format(binascii.hexlify(uid)))
    # Authenticate and read block 4.
    if not pn532.mifare_classic_authenticate_block(uid, 4, PN532.MIFARE_CMD_AUTH_B,
                                                   CARD_KEY):
        print('Erreur authentificaton !')
        continue
    data = pn532.mifare_classic_read_block(4)
    if data is None:
        print('Erreur lecture du tag!')
        continue
    # Check if card has Minecraft block data by looking for header 'MCPI'
    if data[0:4] != b'MCPI':
        print('Tag mal inscrit!')
        continue
    # Parse out the block type and subtype.
    block_id = data[4]
    has_subtype = data[5]
    subtype_id = data[6]
    # Find the block name (it's ugly to search for it, but there are less than 100).
    for block in mcpi_data.BLOCKS:
        if block[1] == block_id:
            block_name = block[0]
            break
    # print('Information !:')
    print('Nichoir: {0}'.format(block_name))
    annotate = open("/dev/shm/mjpeg/user_annotate.txt", 'w')
    annotate.write(' {0}'.format(block_name))
    annotate.close()
    if has_subtype:
        subtype_name = mcpi_data.SUBTYPES[block_name][subtype_id]
        print('Subtype: {0}'.format(subtype_name))
    # Try to create the block in Minecraft.
    # First check if connected to Minecraft world.
    try:
        if mc is None:
            mc = minecraft.Minecraft.create()
        create_block(mc, block_id, subtype_id if has_subtype else None)
        time.sleep(MAX_UPDATE_SEC)
    except socket.error:
        # Socket error, Minecraft probably isn't running.
        print('')
        time.sleep(5)
        continue
