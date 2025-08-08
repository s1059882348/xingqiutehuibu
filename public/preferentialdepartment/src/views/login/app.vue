<!--
 * @Description: 
 * @Version: 1.0.3
 * @Autor: chen wei
 * @Date: 2020-05-11 09:00:03
 * @LastEditors: chen wei
 * @LastEditTime: 2020-05-11 16:36:11
 -->
<template>
  <div class="login-box">
    <div class="title-box" :style="backgroundDiv">
      <div class="title">星球特惠商家系统</div>
    </div>
    <div class="form-box">
      <van-field v-model="username"
        label="账号"
        placeholder="请输入账号" />
      <van-field v-model="password"
        type="password"
        placeholder="请输入密码"
        label="密码" />
    </div>
    <div class="btns">
      <van-button type="info" class="login-btn" @click="login">登录</van-button>
      <a :href="'tel:' + tel_phone">联系客服</a>
    </div>
  </div>
</template>
<script>
import { com } from '@/assets/js/common'
export default {
    data() {
        return {
          username: '',
          password: '',
          backgroundDiv: {
            backgroundImage:'url(' + require('@/assets/img/mask.png') + ')',
            backgroundRepeat:'no-repeat',
            backgroundSize:'100% 100%'
          },
          tel_phone:''
        }
    },
    created() {
       this.getData()
    },
    methods: {
      getData() {
         this.$axios({
           method: 'post',
           url: '/appapi/shop/setting',
           data: {}
         }).then(res => {
              if(res.data.error_code == 0){
                  this.tel_phone = res.data.kefu_phone;
              }else if(res.data.error_code == 1){
                  this.$toast(res.data.error_msg);
              }
         }).catch(e => {
            console.log(e)
         })
      },
      login() {
          if(!this.username) {
            this.$toast("请输入账号")
            return
          }
          if(!this.password) {
              this.$toast("请输入密码")
            return
          }
          com.showLoading()
          this.$axios({
             method: 'post',
             url: '/appapi/shop/login',
             data: {
                username: this.username,
                password: this.password,
             }
          }).then(res => {
             console.log(res);
             if(res.data.error_code == 0){
                 this.$toast("登录成功")
                 window.location.href = "homePage.html"
                 com.closeLoading();
                 localStorage.setItem('token',res.data.sessionid);
             }else if(res.data.error_code == 1){
                 this.$toast(res.data.error_msg);
             }
          }).catch(e => { // 错误信息
                //this.$toast("登录失败")
                com.closeLoading()
                console.log(e);
          })
      }
    }
}
</script>
<style lang="less" scoped>
.login-box {
  height: 100%;
  background: #fff;
  font-family: PingFangSC-Medium,PingFang SC;
  .title-box {
    height: 240px;
    background: linear-gradient(315deg, rgba(22, 100, 255, 1) 0%, rgba(22, 139, 255, 1) 100%);
    background-size: 100% 100%;
    opacity: 0.8;
    .title{
        font-size: 16px;
        font-weight: 500;
        color:rgba(255,255,255,1);
        line-height: 25px;
        text-align: center;
        padding-top: 10px;
    }
  }
  .form-box{
    margin-top: 38px;
    .van-field{
        height: 48px;
        font-size: 14px;
        align-items: center;
    }
  }
  .btns{
    display: flex;
    flex-direction: column;
    padding: 0 12px;
    box-sizing: border-box;
    align-items: center;
    position: fixed;
    bottom: 12px;
    left: 0;
    width: 100%;
    z-index: 10;
    .login-btn{
        width: 100%;
        font-size: 16px;
    }
    a{
        margin-top: 10px;
        font-size: 14px;
        font-weight:400;
        color:rgba(155,155,155,1);
        line-height:22px;
        text-decoration: underline;
    }
  }
}
</style>