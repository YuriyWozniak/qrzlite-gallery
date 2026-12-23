// The Joomla site of the tests: its settings and its articles.
const { execFileSync } = require('node:child_process');
const path = require('node:path');

const site = process.env.JOOMLA_SITE;
const php = (...args) => execFileSync('php', args, { encoding: 'utf8' }).trim();
const tool = (name) => path.join(__dirname, '..', 'Integration', name);

if (!site) throw new Error('Set JOOMLA_SITE to the folder of a Joomla site that has the plugin');

module.exports = {
  /** Collects the script errors of a page. A view transition that a quick navigation cuts short is Joomla's, and no error. */
  watchErrors: (page) => {
    const errors = [];
    page.on('pageerror', (error) => {
      if (!error.message.startsWith('Transition was')) errors.push(error.message);
    });
    return errors;
  },

  /** Joomla cannot find out its address below the server of PHP: it takes that for a command line. */
  setUrl: (url) => php(path.join(site, 'cli', 'joomla.php'), 'config:set', `live_site=${url}`, '-n'),

  /** What Joomla shows in the administrator of a new site: a tour, which leads away from other pages, and a question. */
  stopWelcome: () => php(
    '-r',
    'require "$argv[1]/configuration.php"; $c = new JConfig(); (new mysqli($c->host, $c->user, $c->password, $c->db))'
      + '->query("UPDATE {$c->dbprefix}extensions SET enabled = 0 WHERE element IN (\'guidedtours\', \'stats\') AND type = \'plugin\'");',
    site,
  ),

  /** Turns the plugin on with these settings; the others have their defaults. Returns its id. */
  setParams: (params = {}) => php(tool('params.php'), site, JSON.stringify(params)),

  /** Saves an article and returns its address. */
  article: (title, html) => `?option=com_content&view=article&catid=2&id=${php(tool('article.php'), site, title, html)}`,

  photos: (folder, names) => php(
    '-r',
    '$dir = "$argv[1]/images/$argv[2]"; @mkdir($dir, 0777, true); foreach (array_slice($argv, 3) as $i => $name) {'
      + ' $image = imagecreatetruecolor(900, 600); imagefill($image, 0, 0, 0x336699 + 0x203000 * $i); imagejpeg($image, "$dir/$name.jpg"); }',
    site,
    folder,
    ...names,
  ),
};
