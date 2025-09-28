<?php
// phpcs:ignoreFile
// cSpell:disable
/**
 * @file
 * A database agnostic dump for testing purposes.
 *
 * Provides data for migration from accepted codes to time windows.
 */

use Drupal\Core\Database\Database;

$connection = Database::getConnection();
// Ensure any tables with a serial column with a value of 0 are created as
// expected.
if ($connection->databaseType() === 'mysql') {
  $sql_mode = $connection->query("SELECT @@sql_mode;")->fetchField();
  $connection->query("SET sql_mode = '$sql_mode,NO_AUTO_VALUE_ON_ZERO'");
}

// Set schema version for TFA.
$connection->insert('key_value')
  ->fields([
    'collection',
    'name',
    'value',
  ])
  ->values([
    'collection' => 'system.schema',
    'name' => 'tfa',
    'value' => 'i:8013;',
  ])
  ->execute();

$connection->insert('users_data')
  ->fields([
    'uid',
    'module',
    'name',
    'value',
    'serialized',
  ])
  // Already hashed.
  ->values([
    'uid' => 2,
    'module' => 'tfa',
    'name' => 'tfa_recovery_code',
    // 235 857 768
    // 794 761 197
    // 948 901 394
    // 987 635 207
    // 378 173 068
    // 015 385 239
    // 356 166 132
    // 606 034 648
    // 640 945 890
    // 222 473 079
    'value' => 'a:10:{i:0;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:6im9ORsY4T1tqn69jP3owN==:pnr8n0pr1q47223020s83qn3814446q7pspo60p414n16o65oop6207prq4rp9npp79s51n63469qn12ron675r6op4rsss46q99q1ps0691o2n8894r039oqnr784s5";i:1;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:pqfgzEtA0/82UpHQ8zKgrj==:8r7sro191q4srp6sn1453868o1pp2377272p59r54ons3208p099847pr7016510115pq852pqsn3pr07rors3o31noq4781s1rr201pn037qr10p34p753946100o2q";i:2;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:S0CzuA0qBTANDHFunPi0JN==:55044sso21n59rnp3po43396ssr18325qo07q5685n9888257q9o39o1658n749354q08460s8185r92qs1635n2552q27rn7489s163747n320p4533rop98r2oooo8";i:3;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:6+PuaI8uztu4fMZ4bEaMYN==:30918ro157rpprrorn07260p64q66osn468q99q0146o03755rn6qnn715rr5o89ppns6615697qnsrrs48o11or90817rq292q27oso274471pq778n4r3rpn84970n";i:4;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:bP0NvMElWzjtPXH7k0aGbt==:43o3887p7s2896045s6310167458s8r07rn0r2p481r010oq49508q34nsnos277753qopspn998on10r8229p327oo252668324s7pp641n0p0s591s6604p8039p7p";i:5;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:Ei/19tLUe/33S4oor58tcj==:24rnnq9no97q51n472066q31q3746q0q1sp09r7q50p3sq8324360850769p8n00s782834soqn86n7300os2p819nnp43pq19srn40n0o087n529o7oq19rr9n18s58";i:6;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:v6Zv+ft15+X3dtW1nK3TBj==:86p1qn1qopr60p4nr1o6s25s5qopsp6r89o62rp8po29s1q646nspno4r110s82p0241q5p1p199p05q01n8q2r054358r05n41or61q02q00o1rr145s6980rq0p56n";i:7;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:wHEGa6Mj0JDEKSoadpe7cj==:8392225s5qpos1n639qopq94831pr1r6q6ss98o672715qs7517q6n7815orsqn5p86q990o935375575491q2550q995s682818q73pq1p19sr6qrs22q47o45390qn";i:8;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:Kb9R2mI0TIpAo8PnSpE0bD==:o7574n8833o20p056nqs3390n0q3qp50964o6r6p97s45p14on2s960s3149so903r0r292823n449pr70727n28qos96n80254683q5q6sro9o5191sqr182496492r";i:9;s:189:"zhfgorfvkgrraovgcoxqs2:fun512:10000:jEAeebQI1Y3KWArSQAFbBD==:q1oop1515180s8qr6oq414591o973o187so43r0on14o88p420r53p0q962rs02q661q5qr5328064p7p52p501583r7osp948s1sr522694n37rnqnoqso948209qq0";}',
    'serialized' => 1,
  ])
  // Needs to be hashed.
  ->values([
    'uid' => 3,
    'module' => 'tfa',
    'name' => 'tfa_recovery_code',
    'value' => 'a:10:{i:0;s:27:"zhfgorfvkgrraovg772 961 821";i:1;s:27:"zhfgorfvkgrraovg676 355 702";i:2;s:27:"zhfgorfvkgrraovg069 713 699";i:3;s:27:"zhfgorfvkgrraovg926 584 333";i:4;s:27:"zhfgorfvkgrraovg180 329 288";i:5;s:27:"zhfgorfvkgrraovg106 230 639";i:6;s:27:"zhfgorfvkgrraovg646 761 881";i:7;s:27:"zhfgorfvkgrraovg944 110 103";i:8;s:27:"zhfgorfvkgrraovg305 070 488";i:9;s:27:"zhfgorfvkgrraovg772 349 874";}',
    'serialized' => 1,
  ])
  ->execute();

// Reset the SQL mode.
if ($connection->databaseType() === 'mysql') {
  $connection->query("SET sql_mode = '$sql_mode'");
}
