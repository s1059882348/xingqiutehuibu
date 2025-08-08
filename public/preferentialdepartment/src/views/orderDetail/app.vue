<!--
 * @Description: 
 * @Version: 1.0.3
 * @Autor: chen wei
 * @Date: 2020-05-11 09:00:03
 * @LastEditors: chen wei
 * @LastEditTime: 2020-05-11 17:22:26
 -->
<template>
  <div class="login-box">
    <van-nav-bar class="header"
      :title="entryType ? '评价详情':'订单详情'"
      left-arrow
      @click-left="onClickLeft" />
    
    <div class="content-box">
      <div class="orderMsg">
        <div class="items van-hairline--top-bottom">
          <div class="name">{{orderDetail.proType == 1 ? "美团用户名":"饿了么用户名"}}</div>
          <div class="user-name">{{ orderDetail.third_name }}</div>
        </div>
        <div class="items van-hairline--top-bottom">
          <div class="name">订单号</div>
          <div class="orderBox">
            <van-button type="primary"
              color="#1677FF"
              plain
              round
              size="mini"
              @click="copyUrl(orderDetail.orderId)">复制</van-button>
            <div class="orderid">{{ orderDetail.third_order_sn}}</div>
          </div>
        </div>
        <div class="items van-hairline--top-bottom">
          <div class="name">订单金额</div>
          <div class="user-name">{{ orderDetail.third_amount }}</div>
        </div>
      </div>
      <div class="img-box">
        <div class="title">{{entryType ? "评价凭证（评价截图）" : "订单凭证（订单截图）"}}</div>
        <div class="theImg">
          <van-image
            class="img"
            width="325px"
            height="350px"
            fit="cover"
            :src="orderDetail.url"
            @click="showImg"
          />
        </div>
      </div>
    </div>

    <div class="footer">
      <van-button @click="adopt(0)" class="btn">审核不通过</van-button>
      <van-button @click="adopt(1)" class="btn cur">审核通过</van-button>
    </div>
    <div class="massageBack">
        <van-popup
            v-model="showMassageBack"
            position="bottom"
            >
            <div class="hui-box-new">
                <textarea type="text" v-model="huiValue" :placeholder="placeholderText"></textarea>
                <span class="btn" @click="huiValueFun()">确定</span>
            </div>
        </van-popup>
    </div>
  </div>
</template>
<script>
import { com } from '@/assets/js/common'
import { Dialog, ImagePreview } from 'vant';
export default {
  data() {
    return {
      entryType: 0, // 0是初审核详情，1是评价审核详情
      detailId: '', // 详情的id
      orderDetail: {
        proType: 1, //  1美团  2饿了么
        third_name: 'CMihee',
        third_order_sn: 'BCXI0019983891',
        third_amount: '32.00',
        url: ''
      },
      huiValue:'',
      placeholderText:'请输入原因',
      showMassageBack:false,
    }
  },
  mounted() {
    // 这里是页面加载完成后
    let param = com.getArgs()
    this.entryType = param.entryType - 0
    this.detailId = param.orderId
    this.getData()
  },
  methods: {
    showImg() { // 预览上传的图片
      if(this.orderDetail.url) {
        ImagePreview([this.orderDetail.url])
      }
    },
    copyUrl(str) {
      const input = document.createElement('input')
      document.body.appendChild(input)
      input.setAttribute('value', str)
      input.select()
      if (document.execCommand('copy')) {
        document.execCommand('copy')
      }
      document.body.removeChild(input)
      this.$toast('复制成功')
    },
    onClickLeft() {
      window.history.back()
    },
    getData() {
       com.showLoading();
       this.$axios({
          method: 'post',
          url: '/appapi/shop/orderInfo',
          data: {
              order_id:this.detailId
          }
       }).then(res => {
             console.log(res);
             com.closeLoading()
             if(res.data.error_code == 0){
                 this.orderDetail = res.data.data;
                 if(this.entryType) { // 说明是评价审核的详情
                    this.orderDetail.url = res.data.data.third_comment_image;
                 } else {// 说明是初审核详情
                    this.orderDetail.url = res.data.data.third_order_image;
                 }
             }else if(res.data.error_code == 1){
                 this.$toast(res.data.error_msg);
             }else if(res.data.error_code == 1001){
                 //跳转登录界面
                 location.href = "login.html"
             }
       }).catch(e => {
           console.log(e)
       })
    },
    // 审核通过和不通过
    adopt(type){
      let obj = {}
      if(type){
        obj = {
          title: '审核通过',
          message: '确定审核通过吗？',
        }
      }else{
        obj = {
          title: '审核不通过',
          message: '确定审核不通过吗？',
        }
      }
      Dialog.confirm(obj)
        .then(() => {
          this.submitFun(type)
        })
        .catch(() => { // 取消按钮
        
        });
    },
    submitFun(type){
      if(type == 0){
        this.showMassageBack = true;
      }else{
         this.checkFun(1);
      }
    },
    checkFun(type,reason=''){
        this.$axios({
            method: 'post',
            url: '/appapi/shop/check',
            data: {
                order_id:this.detailId,
                type:this.entryType,
                status:type,
                reason:reason
            }
        }).then(res => {
               console.log(res);
               this.showMassageBack = false;
               this.huiValue = '';
               if(res.data.error_code == 0){
                   this.$toast(res.data.error_msg);
                   window.location.href = "homePage.html"
               }else if(res.data.error_code == 1){
                   this.$toast(res.data.error_msg);
               }
        }).catch(e => {
             console.log(e)
        })
    },
    huiValueFun(){
        if(!this.huiValue){
            this.$toast('请填写审核不通过的原因');
            return
        }
        this.checkFun(0,this.huiValue);
    }

  }
}
</script>
<style lang="less" scoped>
.login-box {
  height: 100%;
  background: #f5f5f5;
  font-family: PingFangSC-Medium, PingFang SC;
  display: flex;
  flex-direction: column;
  .header {
    /deep/ .van-nav-bar__title,
    /deep/ .van-icon {
      font-size: 16px;
      color: #333;
    }
    /deep/ .van-icon {
      font-size: 18px;
    }
  }
  .orderMsg{
    margin: 12px 0;
    background: #fff;
    padding-left: 12px;
    box-sizing: border-box;
    .items{
      height: 48px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-right: 38px;
      box-sizing: border-box;
      .name{
        font-size: 16px;
        font-weight:400;
        color:rgba(51,51,51,1);
      }
      .user-name{
        font-size: 14px;
        font-weight:400;
        color:rgba(74,74,74,1);
      }
      .orderBox{
        display: flex;
        align-items: center;
        .orderid{
          margin-left: 10px;
        }
      }
    }
  }
  .content-box {
    flex: 1;
    overflow: hidden;
    overflow-y: auto;
    box-sizing: border-box;
    .img-box{
      background:rgba(255,255,255,1);
      .title{
        padding: 12px;
        box-sizing: border-box;
        font-size: 16px;
        font-weight:400;
        color:rgba(51,51,51,1);
        line-height: 24px;
      }
      .theImg{
        display: flex;
        justify-content: center;
        /deep/ .van-image__error,/deep/ .van-image__loading{
          background: #D8D8D8;
        }
      }
    }
  }
  .footer {
        height: 73px;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px;
        box-sizing: border-box;
        box-shadow:0px 1px 2px 0px rgba(0,0,0,0.5);
        .btn{
          height: 49px;
          border-radius: 4px;
          margin-right: 12px;
          flex: 1;
          overflow: hidden;
          font-size: 16px;
          font-weight:400;
          color:#333;
          background:#fff;
          line-height: 25px;
          &.cur{
            background:rgba(22,119,255,1);
            color:rgba(255,255,255,1);
          }
          &:last-child{
            margin: 0;
          }
        }
  }
  .hui-box-new{
      display: flex;
      height: 2.98rem;
      padding: 0 .4rem;
      align-items: center;
      background: #fff;
      textarea{
          flex: 1;
          background: #f5f5f5;
          padding: .16rem;
          box-sizing: border-box;
          font-size: .28rem;
          height: 80%;
          align-self: center;
          resize: none;
      }
      .btn{
          font-size: .3rem;
          font-weight: bold;
          color: #1289ff;
          margin-left: .2rem;
          &:active{
              opacity: .8;
          }
      }
  }
}
</style>