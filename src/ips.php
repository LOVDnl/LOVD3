<?php
/*******************************************************************************
 *
 * LEIDEN OPEN VARIATION DATABASE (LOVD)
 *
 * Created     : 2026-11-21
 * Modified    : 2026-12-17
 * For LOVD    : 3.0-31
 *
 * Copyright   : 2004-2026 Leiden University Medical Center; http://www.LUMC.nl/
 * Programmer  : Ivo F.A.C. Fokkema <I.F.A.C.Fokkema@LUMC.nl>
 *
 *
 * This file is part of LOVD.
 *
 * LOVD is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * LOVD is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with LOVD.  If not, see <http://www.gnu.org/licenses/>.
 *
 *************/

define('ROOT_PATH', './');
define('TAB_SELECTED', 'setup');
require ROOT_PATH . 'inc-init.php';

if ($_AUTH) {
    // If authorized, check for updates.
    require ROOT_PATH . 'inc-upgrade.php';
}

// Require manager clearance.
lovd_requireAUTH(LEVEL_MANAGER);





if (PATH_COUNT == 1 && !ACTION) {
    // URL: /ips
    // View all IP entries.

    define('PAGE_TITLE', lovd_getCurrentPageTitle());
    $_T->printHeader();
    $_T->printTitle();

    lovd_showInfoTable('<B>To create a new IP entry, click here.</B>', 'question', '33%', CURRENT_PATH . '?create');

    // Some statistics.
    $zIPs = $_DB->q('SELECT ip_start, ip_end FROM ' . TABLE_IPS . ' ORDER BY ip_start')->fetchAllAssoc();
    $nIPsListed = 0;
    foreach ($zIPs as $zIP) {
        $nIPsListed += ($zIP['ip_end'] - $zIP['ip_start']) + 1;
    }
    print('      ' . number_format($nIPsListed) . ' IP addresses listed (' . number_format($nIPsListed*100/(256*256*256*256), 2) . "% of the internet)<BR><BR>\n");

    // Detect overlaps.
    $aIPsWithOverlap = [];
    foreach ($zIPs as $i => $zIP) {
        if (!$i) {
            continue;
        }

        if ($zIP['ip_start'] < $zIPs[$i-1]['ip_end']) {
            // Overlap!
            $aIPsWithOverlap[] = $zIPs[$i-1];
        }
    }
    if ($aIPsWithOverlap) {
        print('      <B>Entries with overlapping sub entries:</B><BR>' . "\n");
        foreach ($aIPsWithOverlap as $aIP) {
            print('      <A href="' . CURRENT_PATH . '/' . $aIP['ip_start'] . '?edit">' . long2ip($aIP['ip_start']) . "</A><BR>\n");
        }
        print("      <BR>\n");

    } elseif (empty($_GET['search_ip_start']) && empty($_GET['search_ip_range'])) {
        // Find common subnets.
        print('      <TABLE border="0" cellpadding="0" cellspacing="0">' . "\n" .
              '        <TR>' . "\n");
        $aIPStarts = array_map(function ($zIP) { return long2ip($zIP['ip_start']); }, $zIPs);
        // Then, reduce to subnets and group.
        $aSubnets = array_filter(array_count_values(array_map(function ($sIP) { return implode('.', array_slice(explode('.', $sIP), 0, 3)); }, $aIPStarts)), function ($nCount) { return ($nCount >= 2); });
        if ($aSubnets) {
            arsort($aSubnets);
            // Only show the first 15; otherwise, this list will be too long.
            $aSubnets = array_slice($aSubnets, 0, 15);
            print('          <TD width="250" valign="top">' . "\n" .
                  '            Top subnets with multiple entries:<BR>' . "\n");
            foreach ($aSubnets as $sSubnet => $nCount) {
                print('            <A href="' . CURRENT_PATH . '?search_ip_start=' . rawurlencode('>=' . ip2long("$sSubnet.0") . ' <=' . ip2long("$sSubnet.255")) . '">' . $sSubnet . ".</A> ($nCount)<BR>\n");
            }
            print("          </TD>\n");
        }

        // Also check the networks.
        $aNetworks = array_filter(array_count_values(array_map(function ($sIP) { return implode('.', array_slice(explode('.', $sIP), 0, 2)); }, $aIPStarts)), function ($nCount) { return ($nCount >= 2); });
        if ($aNetworks) {
            arsort($aNetworks);
            // Only show the first 15; otherwise, this list will be too long.
            $aNetworks = array_slice($aNetworks, 0, 15);
            // Resort by keys, so I can quickly see which networks are related.
            ksort($aNetworks);
            print('          <TD width="250" valign="top">' . "\n" .
                  '            Top networks with multiple entries:<BR>' . "\n");
            foreach ($aNetworks as $sNetwork => $nCount) {
                print('            <A href="' . CURRENT_PATH . '?search_ip_start=' . rawurlencode('>=' . ip2long("$sNetwork.0.0") . ' <=' . ip2long("$sNetwork.255.255")) . '">' . $sNetwork . ".</A> ($nCount)<BR>\n");
            }
            print("          </TD>\n");
        }

        // Also check the primary networks.
        $aNetworks = array_filter(array_count_values(array_map(function ($sIP) { return strstr($sIP, '.', true); }, $aIPStarts)), function ($nCount) { return ($nCount >= 2); });
        if ($aNetworks) {
            arsort($aNetworks);
            // Only show the first 15; otherwise, this list will be too long. We have to set an additional parameter in array_slice() because it thinks our primary network IDs are numbers.
            $aNetworks = array_slice($aNetworks, 0, 15, true);
            // Resort by keys, so I can quickly see which networks are related.
            ksort($aNetworks);
            print('          <TD width="250" valign="top">' . "\n" .
                  '            Top primary networks with multiple entries:<BR>' . "\n");
            foreach ($aNetworks as $sNetwork => $nCount) {
                print('            <A href="' . CURRENT_PATH . '?search_ip_start=' . rawurlencode('>=' . ip2long("$sNetwork.0.0.0") . ' <=' . ip2long("$sNetwork.255.255.255")) . '">' . $sNetwork . ".</A> ($nCount)<BR>\n");
            }
            print("          </TD>\n");
        }
        print('        </TR>' . "\n" .
              '      </TABLE><BR>' . "\n\n");
    }

    require ROOT_PATH . 'class/object_ips.php';
    $_DATA = new LOVD_IP();

    $_DATA->viewList('IPs', array('show_options' => true));

    $_T->printFooter();
    exit;
}





if (PATH_COUNT == 1 && ACTION == 'create') {
    // URL: /ips?create
    // Create a new IP entry.

    define('LOG_EVENT', 'IPCreate');
    define('PAGE_TITLE', lovd_getCurrentPageTitle());

    require ROOT_PATH . 'class/object_ips.php';
    $_DATA = new LOVD_IP();
    require ROOT_PATH . 'inc-lib-form.php';

    if (!empty($_POST)) {
        lovd_errorClean();

        $_DATA->checkFields($_POST);

        if (!lovd_error()) {
            // Fields to be used.
            $aFields = array('ip_start', 'ip_end', 'level', 'reason', 'annotation');

            // Prepare values.
            $sIPStart = str_replace('*', '0', $_POST['name']);
            $sIPEnd = str_replace('*', '255', $_POST['name']);
            while (substr_count($sIPStart, '.') < 3) {
                $sIPStart .= '.0';
                $sIPEnd .= '.255';
            }
            $_POST['ip_start'] = ip2long($sIPStart);
            $_POST['ip_end'] = ip2long($sIPEnd);
            $b = $_DATA->insertEntry($_POST, $aFields);

            // Write to log...
            lovd_writeLog('Event', LOG_EVENT, 'Created IP entry ' . $_POST['ip_start'] . ' (' . $_POST['name'] . ')');

            // Thank the user...
            header('Refresh: 3; url=' . lovd_getInstallURL() . $_PE[0] . '/' . $_POST['ip_start'] . '?edit');

            $_T->printHeader();
            $_T->printTitle();
            lovd_showInfoTable('Successfully created the IP entry!', 'success');

            $_T->printFooter();
            exit;
        }

    } else {
        // Default values.
        $_DATA->setDefaultValues();
    }



    $_T->printHeader();
    $_T->printTitle();

    if (GET) {
        print('      To create a new IP entry, please fill out the form below.<BR>' . "\n" .
              '      <BR>' . "\n\n");
    }

    lovd_errorPrint();

    // Tooltip JS code.
    lovd_includeJS('inc-js-tooltip.php');

    // Table.
    print('      <FORM action="' . CURRENT_PATH . '?' . ACTION . '" method="post">' . "\n");

    // Array which will make up the form table.
    $aForm = array_merge(
        $_DATA->getForm(),
        array(
            array('', '', 'submit', 'Create IP entry'),
        ));
    lovd_viewForm($aForm);

    print('</FORM>' . "\n\n");

    $_T->printFooter();
    exit;
}





if (PATH_COUNT == 1 && ACTION == 'bulk-create') {
    // URL: /ips?bulk-create
    // Create new IP entries in bulk.

    define('LOG_EVENT', 'IPCreateBulk');
    define('PAGE_TITLE', lovd_getCurrentPageTitle());

    require ROOT_PATH . 'class/object_ips.php';
    $_DATA = new LOVD_IP();
    require ROOT_PATH . 'inc-lib-form.php';

    if (!empty($_POST)) {
        lovd_errorClean();

        $_DATA->checkFields($_POST);

        if (!lovd_error()) {
            // Fields to be used.
            $aFields = array('ip_start', 'ip_end', 'level', 'reason', 'annotation');

            $nCreated = 0;
            foreach (preg_split('/\s+/', $_POST['name']) as $sIP) {
                // Prepare values.
                $sIPStart = str_replace('*', '0', $sIP);
                $sIPEnd = str_replace('*', '255', $sIP);
                while (substr_count($sIPStart, '.') < 3) {
                    $sIPStart .= '.0';
                    $sIPEnd .= '.255';
                }
                $_POST['ip_start'] = ip2long($sIPStart);
                $_POST['ip_end'] = ip2long($sIPEnd);
                $b = $_DATA->insertEntry($_POST, $aFields);
                $nCreated++;
            }

            // Write to log...
            lovd_writeLog('Event', LOG_EVENT, "Created $nCreated IP entries in bulk");

            // Thank the user...
            header('Refresh: 3; url=' . lovd_getInstallURL() . $_PE[0]);

            $_T->printHeader();
            $_T->printTitle();
            lovd_showInfoTable("Successfully created $nCreated IP entries!", 'success');

            $_T->printFooter();
            exit;
        }

    } else {
        // Default values.
        $_DATA->setDefaultValues();
    }



    $_T->printHeader();
    $_T->printTitle();

    if (GET) {
        print('      To create new IP entries in bulk, please fill out the form below.<BR>' . "\n" .
              '      <BR>' . "\n\n");
    }

    lovd_errorPrint();

    // Tooltip JS code.
    lovd_includeJS('inc-js-tooltip.php');

    // Table.
    print('      <FORM action="' . CURRENT_PATH . '?' . ACTION . '" method="post">' . "\n");

    // Array which will make up the form table.
    $aForm = array_merge(
        $_DATA->getForm(),
        array(
            array('', '', 'submit', 'Create IP entries'),
        ));
    lovd_viewForm($aForm);

    print('</FORM>' . "\n\n");

    $_T->printFooter();
    exit;
}





if (PATH_COUNT == 2 && ctype_digit($_PE[1]) && ACTION == 'edit') {
    // URL: /ips/1?edit
    // Edit specific entry.

    $nID = lovd_getCurrentID();
    define('PAGE_TITLE', lovd_getCurrentPageTitle());
    define('LOG_EVENT', 'IPEdit');

    require ROOT_PATH . 'class/object_ips.php';
    $_DATA = new LOVD_IP();
    $zData = $_DATA->loadEntry($nID);
    require ROOT_PATH . 'inc-lib-form.php';

    // Collect information on the previous and next IP entries.
    $zPrevIP = $_DB->q(
        'SELECT ip_start, ip_end FROM ' . TABLE_IPS . ' WHERE ip_start < ? ORDER BY ip_start DESC LIMIT 1',
        [$zData['ip_start']])->fetchAssoc();
    $zNextIP = $_DB->q(
        'SELECT ip_start, ip_end, level, reason, annotation, IF(ip_start = ip_end, INET_NTOA(ip_start), CONCAT(INET_NTOA(ip_start), " - ", INET_NTOA(ip_end))) AS ip_range FROM ' . TABLE_IPS . ' WHERE ip_start > ? ORDER BY ip_start ASC LIMIT 1',
        [$zData['ip_start']])->fetchAssoc();

    // All the logic for stretching, filling, and merging.
    $bStretchUp = $bStretchDown = $bFillUp = $bFillDown = $bMergeDown = false;
    // Only offer to fill up if we already have at least 20 subnets blocked in this network.
    // Count how many IPs are listed already in this (secondary) network.
    $nIPsListedInNetwork = $_DB->q('SELECT SUM((ip_end - ip_start) + 1) FROM ' . TABLE_IPS . ' WHERE ip_start >= ? AND ip_end <= ?',
        [lovd_getIPNetworkStart($zData['ip_start']), lovd_getIPNetworkEnd($zData['ip_end'])])->fetchColumn();

    // Up?
    if (!lovd_isIPFirstInSubnet($zData['ip_start'])
        && (!$zPrevIP || lovd_getIPSubnetEnd($zPrevIP['ip_end']) < lovd_getIPSubnetStart($zData['ip_start']))) {
        $bStretchUp = true;
    } elseif (lovd_isIPFirstInSubnet($zData['ip_start']) && !lovd_isIPFirstInNetwork($zData['ip_start'])
        && (lovd_getIPInfo(long2ip($zData['ip_start']))['company'] ?? '') == (lovd_getIPInfo(long2ip($zData['ip_start']-256))['company'] ?? '')
        && $nIPsListedInNetwork >= (20*256)
        && (!$zPrevIP || ($zData['ip_start'] - $zPrevIP['ip_end']) > 256)) {
        // There is space to fill up, and if we're doing a company check, the previous subnet has the same company.
        $bFillUp = true;
    }

    // Down?
    if ($zNextIP && $zData['level'] == $zNextIP['level']
        && lovd_getIPSubnetStart($zData['ip_end']) >= lovd_getIPSubnetStart($zNextIP['ip_start'])) {
        // Merging within the same subnet OR merging with an overlapping entry.
        $bMergeDown = true;
    } elseif ($zNextIP && $zData['level'] == $zNextIP['level']
        && lovd_getIPNetworkStart($zData['ip_end']) == lovd_getIPNetworkStart($zNextIP['ip_start'])
        && ((lovd_getIPInfo(long2ip($zData['ip_end']))['company'] ?? '') == (lovd_getIPInfo(long2ip($zNextIP['ip_start']))['company'] ?? '')
            || ($zData['reason'] == $zNextIP['reason'] && $zData['annotation'] == $zNextIP['annotation']))
        && ($zNextIP['ip_start'] - $zData['ip_end']) < (50*256)) {
        // Merging within the same network.
        $bMergeDown = true;
    } elseif ($zNextIP && $zData['level'] == $zNextIP['level']
        && lovd_getIPPrimaryNetworkStart($zData['ip_end']) == lovd_getIPPrimaryNetworkStart($zNextIP['ip_start'])
        && ($zData['ip_end'] - $zData['ip_start'] + 1) >= (256*256)
        && ($zNextIP['ip_end'] - $zNextIP['ip_start'] + 1) >= (256*256)
        && ($zNextIP['ip_start'] - $zData['ip_end']) == 1
        && $zData['reason'] == $zNextIP['reason'] && $zData['annotation'] == $zNextIP['annotation']) {
        // Merging two adjacent full network blocks, within the same primary network.
        // The company description doesn't necessarily need to be the same, but our reason and annotation should be.
        $bMergeDown = true;
    } elseif (!lovd_isIPLastInSubnet($zData['ip_end'])
        && (!$zNextIP || lovd_getIPSubnetEnd($zData['ip_end']) < lovd_getIPSubnetStart($zNextIP['ip_start']))) {
        $bStretchDown = true;
    } elseif (lovd_isIPLastInSubnet($zData['ip_end']) && !lovd_isIPLastInNetwork($zData['ip_end'])
        && (lovd_getIPInfo(long2ip($zData['ip_end']))['company'] ?? '') == (lovd_getIPInfo(long2ip($zData['ip_end']+256))['company'] ?? '')
        && $nIPsListedInNetwork >= (20*256)
        && (!$zNextIP || ($zNextIP['ip_start'] - $zData['ip_end']) > 256)) {
        // There is space to fill down, and if we're doing a company check, the previous subnet has the same company.
        $bFillDown = true;
    }



    if (!empty($_POST)) {
        lovd_errorClean();

        $_DATA->checkFields($_POST);

        if (!lovd_error()) {
            // Fields to be used.
            $aFields = array('level', 'reason', 'annotation');

            if (!empty($_POST['stretch-up']) && $bStretchUp) {
                // Instead of editing normally, we'll also update the start IP to *.0.
                $nNewID = lovd_getIPSubnetStart($zData['ip_start']);
                $_DATA->updateEntry(['ip_start' => $nID], $_POST, $aFields);
                // By design, updateEntry() can't help us, as we need to change the ID of the entry.
                $b = $_DB->q('UPDATE ' . TABLE_IPS . ' SET ip_start = ? WHERE ip_start = ?', [$nNewID, $nID]);

            } elseif (!empty($_POST['stretch-down']) && $bStretchDown) {
                // Instead of editing normally, we'll also update the end IP to *.255.
                $aFields[] = 'ip_end';
                $_POST['ip_end'] = lovd_getIPSubnetEnd($zData['ip_end']);
                $_DATA->updateEntry(['ip_start' => $nID], $_POST, $aFields);

            } elseif (!empty($_POST['fill-up']) && $bFillUp) {
                // Instead of editing normally, we'll also move the start IP toward the end of the network.
                // If we're getting any IP info, then let it depend on the company info,
                //  to make sure we're not crossing into another company's subnet.
                $nUpdates = 0;
                while (!lovd_isIPFirstInNetwork($zData['ip_start']) && $nUpdates < 25
                    && ($zData['ip_start'] - max(($zPrevIP['ip_end'] ?? -1), (lovd_getIPNetworkStart($zData['ip_start'])-1))) > 256) {
                    $nNewID = $zData['ip_start'] - 256;
                    // If we can get IP info, make sure the companies match.
                    if ((lovd_getIPInfo(long2ip($nNewID))['company'] ?? '') == (lovd_getIPInfo(long2ip($zData['ip_start']))['company'] ?? '')) {
                        // Same company, or we don't have IP data. Update the record.
                        $_DATA->updateEntry(['ip_start' => $nID], $_POST, $aFields);
                        // By design, updateEntry() can't help us, as we need to change the ID of the entry.
                        $b = $_DB->q('UPDATE ' . TABLE_IPS . ' SET ip_start = ? WHERE ip_start = ?', [$nNewID, $zData['ip_start']]);
                        $zData['ip_start'] = $nNewID;
                        $nUpdates++;
                    } else {
                        // Abort.
                        $nNewID = $zData['ip_start'];
                        break;
                    }
                }

            } elseif (!empty($_POST['fill-down']) && $bFillDown) {
                // Instead of editing normally, we'll also move the end IP toward the end of the network.
                // If we're getting any IP info, then let it depend on the company info,
                //  to make sure we're not crossing into another company's subnet.
                // One major difference between the fill-up and fill-down is that, when the next network has an IP from
                //  the same company and we're not so far from our own network's end, that we'll just blindly fill down.
                $aFields[] = 'ip_end';
                if ((lovd_getIPNetworkEnd($zData['ip_end']) - $zData['ip_end']) <= (50*256)
                    && $zNextIP && (lovd_getIPNetworkStart($zNextIP['ip_start']) - lovd_getIPNetworkEnd($zData['ip_end'])) == 1
                    && (lovd_getIPInfo(long2ip($zData['ip_end']))['company'] ?? '') == (lovd_getIPInfo(long2ip($zNextIP['ip_start']))['company'] ?? '')) {
                    // Simple fill-down.
                    $_POST['ip_end'] = lovd_getIPNetworkEnd($zData['ip_end']);
                    $_DATA->updateEntry(['ip_start' => $nID], $_POST, $aFields);

                } else {
                    $nUpdates = 0;
                    while (!lovd_isIPLastInNetwork($zData['ip_end']) && $nUpdates < 25
                        && (min((lovd_getIPNetworkEnd($zData['ip_end'])+1), ($zNextIP['ip_start'] ?? (256*256*256*256))) - $zData['ip_end']) > 256) {
                        $_POST['ip_end'] = $zData['ip_end'] + 256;
                        // If we can get IP info, make sure the companies match.
                        if ((lovd_getIPInfo(long2ip($zData['ip_end']))['company'] ?? '') == (lovd_getIPInfo(long2ip($_POST['ip_end']))['company'] ?? '')
                            || (in_array($zData['annotation'], $aBadCompanies) && isset($aBadCompanies[(lovd_getIPInfo(long2ip($_POST['ip_end']))['company'] ?? '')])
                                    && $zData['annotation'] == $aBadCompanies[(lovd_getIPInfo(long2ip($_POST['ip_end']))['company'] ?? '')])) {
                            // Same company, or we don't have IP data. Update the record.
                            $_DATA->updateEntry(['ip_start' => $nID], $_POST, $aFields);
                            $zData['ip_end'] = $_POST['ip_end'];
                            $nUpdates++;
                        } else {
                            // Abort.
                            break;
                        }
                    }
                }

            } elseif (!empty($_POST['merge-down']) && $bMergeDown) {
                // Instead of editing normally, we'll also update the end IP and merge.
                // Note, the "next" IP may actually be an overlapping IP!
                $aFields[] = 'ip_end';
                $_POST['ip_end'] = max($zData['ip_end'], $zNextIP['ip_end']); // This handles overlapping IPs.
                $_DB->beginTransaction();
                $_DATA->updateEntry(['ip_start' => $nID], $_POST, $aFields);
                $_DATA->deleteEntry(['ip_start' => $zNextIP['ip_start']]);
                $_DB->commit();

            } else {
                $_DATA->updateEntry(['ip_start' => $nID], $_POST, $aFields);
            }

            // Write to log...
            lovd_writeLog('Event', LOG_EVENT, 'Edited IP entry ' . $nID . ' (' . $zData['ip_range'] . ')');

            // We don't thank the user, we want to move on quickly.
            if (!isset($nNewID)) {
                header('Location: ' . lovd_getInstallURL() . CURRENT_PATH . '?' . ACTION);
            } else {
                header('Location: ' . lovd_getInstallURL() . $_PE[0] . "/$nNewID?" . ACTION);
            }
            exit;
        }

    } else {
        // Load current values.
        $_POST = array_merge($_POST, $zData);
    }



    $_T->printHeader();
    $_T->printTitle();

    // On the right of the page, show IP information from IPInfo.io.
    print('
      <DIV style="border: 0px; border-radius: 5px; background-color: #DDDDDD; padding: 10px; position: absolute; right: 10px; width: 400px;">' . "\n");
    foreach (array_unique([$zData['ip_start'], $zData['ip_end']]) as $i => $nIP) {
        if ($i) {
            // This is the second IP.
            print("        <BR>\n");
        }
        $aIP = array_merge(
            [
                'IP' => long2ip($nIP),
            ],
            lovd_getIPInfo(long2ip($nIP))
        );
        foreach ($aIP as $key => $val) {
            print("        <B>$key</B>: $val<BR>\n");
        }
    }
    // Also provide some links for navigation.
    print('        <BR><A style="color : #000000;" href="ips?search_ip_start=' . rawurlencode('>=' . lovd_getIPPrimaryNetworkStart($zData['ip_start']) . ' <=' . lovd_getIPPrimaryNetworkEnd($zData['ip_end'])) . '">View primary network</A><BR>' . "\n" .
          '      </DIV>' . "\n\n");



    lovd_errorPrint();

    // Tooltip JS code.
    lovd_includeJS('inc-js-tooltip.php');

    // Table.
    print('      <FORM action="' . CURRENT_PATH . '?' . ACTION . '" method="post" onsubmit="return lovd_checkForm();">' . "\n");

    // Array which will make up the form table.
    $aForm = array_merge(
                 $_DATA->getForm(),
                 array(
                        array('', '', 'submit', 'Edit IP entry'),
                      ));

    // If we can stretch the IP up, offer to do so.
    if ($bStretchUp) {
        $aForm[] = ['', '', 'submit', 'Stretch up to *.0', 'stretch-up'];
    } elseif ($bFillUp) {
        $aForm[] = ['', '', 'submit', 'Stretch up toward start of network', 'fill-up'];
    } else {
        // Create some space to avoid "jumping" of the form.
        $aForm[] = 'skip';
    }

    // If we can stretch the IP down, offer to do so.
    if ($bStretchDown) {
        $aForm[] = ['', '', 'submit', 'Stretch down to *.255', 'stretch-down'];
    } elseif ($bFillDown) {
        $aForm[] = ['', '', 'submit', 'Stretch down toward end of network', 'fill-down'];
    } else {
        // Create some space to avoid "jumping" of the form.
        $aForm[] = 'skip';
    }

    // Show the next entry if it's within the same primary network so you can navigate there easily,
    //  and perhaps we can offer to merge these entries.
    if ($zNextIP && lovd_getIPPrimaryNetworkStart($zData['ip_end']) == lovd_getIPPrimaryNetworkStart($zNextIP['ip_start'])) {
        $aForm = array_merge($aForm, [
            'skip',
            'hr',
            ['Next entry', '', 'print', $zNextIP['ip_range'] . ' (<A href="' . $_PE[0] . '/' . $zNextIP['ip_start'] . '?edit' . (empty($_REQUEST['automating'])? '' : '&automating=1') . '">edit</A>) (distance: ' . ($zNextIP['ip_start'] - $zData['ip_end']) . ' IPs)'],
            ['Level', '', 'print', $zNextIP['level']],
            ['Reason', '', 'print', $zNextIP['reason']],
            ['Annotation', '', 'print', $zNextIP['annotation']],
            ['Company', '', 'print', (lovd_getIPInfo(long2ip($zNextIP['ip_start']))['company'] ?? '')],
            ['Country', '', 'print', (lovd_getIPInfo(long2ip($zNextIP['ip_start']))['country'] ?? '')],
        ]);
        // Can we merge?
        if ($bMergeDown) {
            $aForm[] = ['', '', 'submit', 'Merge these entries', 'merge-down'];
        }
    }
    lovd_viewForm($aForm);

    print('</FORM>' . "\n\n");

    $_T->printFooter();
    exit;
}
?>
