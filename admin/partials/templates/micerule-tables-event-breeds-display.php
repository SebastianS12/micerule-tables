<?php
global $post;

$locationID = LocationHelper::getIDFromLocationPostID($post->ID);
$locationSecretaryIDs = LocationSecretariesService::getUserIDs($locationID);
$unlinkedNames = LocationSecretariesService::getUnlinkedNames($locationID);
$linkedCount = count($locationSecretaryIDs);
?>
<h3>Location Secretaries</h3>
<?php for($i = 0; $i < max(2, $linkedCount + count($unlinkedNames)); $i++){
  $unlinkedName = $unlinkedNames[$i - $linkedCount] ?? null; ?>
  <select autocomplete = "off" name= "micerule_table_location_secretaries[]">
    <option value=''>Please Select</option>
    <?php if($unlinkedName !== null){ ?>
      <option value="<?php echo esc_attr(LocationSecretariesService::KEEP_PREFIX.$unlinkedName); ?>" selected="selected"><?php echo esc_html($unlinkedName); ?> (no user account)</option>
    <?php }
    echo AccountLinkService::getUserOptionsHtml($locationSecretaryIDs[$i] ?? null); ?>
  </select>
<?php } ?>
