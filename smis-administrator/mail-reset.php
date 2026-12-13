<div style="border:solid 1px  #38799a; padding:20px; max-width:950px; margin:0 auto; padding:20px;">
    <table style="text-align: center; font-family:tahoma; width:100%;">
        <tr><td colspan="10"><img style='width:100%; height:auto;' src="<?php echo getLogo(); ?>" /></td></tr>
        <tr><td colspan="10" style="text-align:left;" ><p>Hi <?php echo $_POST['reset_name']; ?>,</p></td></tr>

        <tr><td colspan="10" style="text-align:left;" ><p>To reset your <?php echo getSettings($db,"smis_autonomous_title","SMIS"); ?> account password, please follow this link:</p></td></tr>
        <tr><td colspan="10" style="text-align:left;" ><p><a href='<?php echo $_POST['reset_link']; ?>' target='_blank'><?php echo $_POST['reset_link']; ?></a></p></td></tr>

        <tr><td colspan="10" style="text-align:left;" ><p>Important Information</p></td></tr>
        <tr><td colspan="10" style="text-align:left;" >
            <ol>
                <li>Please do not reply to this email. This mailbox is not monitored and you will not receive a response.</li>
                <li>If you have received this email in error, please notify us at <?php echo getSettings($db,"smis_autonomous_email","goblooge@gmail.com"); ?> so we can avoid this in the future.</li>
            </ol>
        </td></tr>
        <tr><td colspan="10" style="text-align:left;" ><p>Best Regard</p></td></tr>

        </tr>
        <tr>
            <td colspan="10">
                </br></br>
                <div style="color:white; width:100%; background:#282a2b;padding-top:10px; padding-bottom:10px;"><a style="text-decoration:none; color:white;" href="<?php echo get_base_url(); ?>"><?php echo get_base_url(); ?></a></div>
                <div style="color:white; width:100%; background:#282a2b;padding-top:10px; padding-bottom:10px;"><?php echo getSettings($db,"smis_autonomous_title","SMIS"); ?></div>
                <div style="color:white; width:100%; background:#282a2b;padding-top:10px; padding-bottom:10px;"><?php echo getSettings($db,"smis_autonomous_address",""); ?></div>
                <div style="color:white; width:100%; background:#282a2b;padding-top:10px; padding-bottom:10px;">(<?php echo getSettings($db,"smis_autonomous_contact",""); ?>)</div>
            </td>
        </tr>
    </table>
</div>