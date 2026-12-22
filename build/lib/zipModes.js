/**
 * Unix permissions of a ZIP made on Windows: tar stores 0777 / 0666 there, and `unzip` on a server keeps them, so
 * everybody could write the module's files. Sets 0755 for folders and 0644 for files in the ZIP's central directory;
 * the packed data stays as it is.
 */
const fs = require('fs');

const END = 0x06054b50, ENTRY = 0x02014b50, UNIX = 3;

function setZipModes(zipFile) {
    const zip = fs.readFileSync(zipFile);
    let end = zip.length - 22;
    while (end >= 0 && zip.readUInt32LE(end) !== END) end--;
    if (end < 0) throw new Error(zipFile + ' is not a ZIP');

    const count = zip.readUInt16LE(end + 10);
    let at = zip.readUInt32LE(end + 16);
    for (let i = 0; i < count; i++) {
        if (zip.readUInt32LE(at) !== ENTRY) throw new Error(zipFile + ': broken central directory');
        const nameLength = zip.readUInt16LE(at + 28);
        const folder = zip[at + 46 + nameLength - 1] === 0x2f; // the name ends with "/"
        zip[at + 5] = UNIX;
        zip.writeUInt32LE((((folder ? 0o040755 : 0o100644) << 16) | (folder ? 0x10 : 0)) >>> 0, at + 38);
        at += 46 + nameLength + zip.readUInt16LE(at + 30) + zip.readUInt16LE(at + 32);
    }
    if (at !== end) throw new Error(zipFile + ': the central directory does not end where it should');
    fs.writeFileSync(zipFile, zip);
}

module.exports = { setZipModes };
