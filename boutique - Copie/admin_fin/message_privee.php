<?php require_once('header.php'); ?>

<link rel="stylesheet" href="style/jquery-ui.css">
        <link rel="stylesheet" href="style/bootstrap.min.css">
        <link rel="stylesheet" href="style/emojionearea.min.css">
        <script src="style/jquery.js"></script>
        <script src="style/jquery-ui.js"></script>
        <script src="style/jquery.form.min.js"></script>



<section class="content-header">
	<div class="content-header-left">
		<h1>Message de Kim</h1>
	</div>

</section>
<style>

.chat_message_area
{
  position: relative;
  width: 100%;
  height: auto;
  background-color: #FFF;
    border: 1px solid #CCC;
    border-radius: 3px;
}

#group_chat_message
{
  width: 100%;
  height: auto;
  min-height: 80px;
  overflow: auto;
  padding:6px 24px 6px 12px;
}

.image_upload
{
  position: absolute;
  top:3px;
  right:3px;
}
.image_upload > form > input
{
    display: none;
}

.image_upload img
{
    width: 24px;
    cursor: pointer;
}

</style>
<?php
//echo $_GET['id'];
$_SESSION['id_boutique']= $_GET['id'];




//echo $_SESSION['id_boutique'];
?>

<?php
//$_GET['message_exp'] ='';
  $boutique_idss = $_SESSION['boutique_id'] = $_GET['message_exp'];
 $cust_idsss= $_SESSION['cust_id'] = $_GET['id'];
            ?>

<section class="content">
	<div class="row">
		<div class="col-md-12">
			<div class="box box-info">
				<div class="box-body table-responsive">
					
					<div id="group_chat_dialog" title="Group Chat Window">
  <div id="group_chat_historys" style="height:400px; border:1px solid #ccc; overflow-y: scroll; margin-bottom:24px; padding:16px;">

  </div>
  <div class="form-group">
    <!--<textarea name="group_chat_message" id="group_chat_message" class="form-control"></textarea>!-->
    <div class="chat_message_area">
      <div id="group_chat_message" contenteditable class="form-control">

      </div>
      <div class="image_upload">
        <form id="uploadImage" method="post" action="upload.php">
          <label for="uploadFile"><img src="upload.png" /></label>
          <input type="file" name="uploadFile" id="uploadFile" accept=".jpg, .png" />
        </form>
      </div>
    </div>
  </div>
  <div class="form-group" align="right">
    <button type="button" name="send_group_chat" id="send_group_chat" class="btn btn-info">Send</button>
  </div>
</div>
				</div>
			</div>
		</div>
	</div>
</section>


<div class="modal fade" id="confirm-delete" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title" id="myModalLabel">Delete Confirmation</h4>
            </div>
            <div class="modal-body">
                <p>Are you sure want to delete this item?</p>
                <p style="color:red;">Be careful! This product will be deleted from the order table, payment table, size table, color table and rating table also.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <a class="btn btn-danger btn-ok">Delete</a>
            </div>
        </div>
    </div>
</div>
       <script type="text/javascript">
  $(document).ready(function(){


  group_chat_historyst();

  setInterval(function(){
    update_last_activity();
    fetch_user();
    update_chat_history_data();
    fetch_group_chat_history();
    group_chat_historyst();
  }, 5000);

  setInterval(function(){
    var id = $(this).attr('id');
    $.ajax({
      url:"chat.php",
      method:"POST",
      success:function(data){
        $('#group_chat_historys').html(data);
      }
    })
  }, 5000);

  
    function group_chat_historyst()
  {
    $.ajax({
      url:"chat.php",
      method:"POST",
      success:function(data){
        $('#group_chat_historys').html(data);
      }
    })
  }
  function update_chat_history_data()
  {
    $('.chat_history').each(function(){
      var boutique_id = $(this).data('touserid');
      fetch_user_chat_history(boutique_id);
    });
  }

  $('#send_group_chat').click(function(){
    var chat_message = $.trim($('#group_chat_message').html());
    var action = 'insert_data';
    if(chat_message != '')
    {
      $.ajax({
        url:"group_chats.php",
        method:"POST",
        data:{chat_message:chat_message, action:action},
        success:function(data){
          $('#group_chat_message').html('');
          $('#group_chat_historys').html(data);
        }
      })
    }
    else
    {
      alert('Type something');
    }
  });


  function fetch_group_chat_history()
  {
    var group_chat_dialog_active = $('#is_active_group_chat_window').val();
    var action = "fetch_data";
    if(group_chat_dialog_active == 'yes')
    {
      $.ajax({
        url:"group_chats.php",
        method:"POST",
        data:{action:action},
        success:function(data)
        {
          $('#group_chat_historys').html(data);
        }
      })
    }
  }

$('#uploadFile').on('change', function(){
    $('#uploadImage').ajaxSubmit({
      target: "#group_chat_message",
      resetForm: true
    });
  });
$(document).on('click', '.remove_chat', function(){
    var customer_message_privee_id = $(this).attr('id');
    if(confirm("Are you sure you want to remove this chat?"))
    {
      $.ajax({
        url:"remove_chats.php",
        method:"POST",
        data:{customer_message_privee_id:customer_message_privee_id},
        success:function(data)
        {
          update_chat_history_data();
        }
      })
    }
  });
  
  
});
</script>
 <!--      <script type="text/javascript">
  $(document).ready(function(){


  group_chat_historyst();

  setInterval(function(){
    update_last_activity();
    fetch_user();
    update_chat_history_data();
    fetch_group_chat_history();
    group_chat_historyst();
  }, 5000);

  setInterval(function(){
    var id = $(this).attr('id');
    $.ajax({
      url:"chat.php",
      method:"POST",
      success:function(data){
        $('#group_chat_historys').html(data);
      }
    })
  }, 5000);

  
    function group_chat_historyst()
  {
    $.ajax({
      url:"chat.php",
      method:"POST",
      success:function(data){
        $('#group_chat_historys').html(data);
      }
    })
  }
  function update_chat_history_data()
  {
    $('.chat_history').each(function(){
      var boutique_id = $(this).data('touserid');
      fetch_user_chat_history(boutique_id);
    });
  }

  $('#send_group_chat').click(function(){
    var chat_message = $.trim($('#group_chat_message').html());
    var action = 'insert_data';
    if(chat_message != '')
    {
      $.ajax({
        url:"group_chats.php",
        method:"POST",
        data:{chat_message:chat_message, action:action},
        success:function(data){
          $('#group_chat_message').html('');
          $('#group_chat_historys').html(data);
        }
      })
    }
    else
    {
      alert('Type something');
    }
  });


  function fetch_group_chat_history()
  {
    var group_chat_dialog_active = $('#is_active_group_chat_window').val();
    var action = "fetch_data";
    if(group_chat_dialog_active == 'yes')
    {
      $.ajax({
        url:"group_chats.php",
        method:"POST",
        data:{action:action},
        success:function(data)
        {
          $('#group_chat_historys').html(data);
        }
      })
    }
  }

$('#uploadFile').on('change', function(){
    $('#uploadImage').ajaxSubmit({
      target: "#group_chat_message",
      resetForm: true
    });
  });
$(document).on('click', '.remove_chat', function(){
    var customer_message_privee_id = $(this).attr('id');
    if(confirm("Are you sure you want to remove this chat?"))
    {
      $.ajax({
        url:"remove_chats.php",
        method:"POST",
        data:{customer_message_privee_id:customer_message_privee_id},
        success:function(data)
        {
          update_chat_history_data();
        }
      })
    }
  });
  
  
});
</script>-->
<!--<?php require_once('footers.php'); ?>-->