<!--
 * @Description: 
 * @Version: 1.0.3
 * @Autor: chen wei
 * @Date: 2020-05-11 09:00:03
 * @LastEditors: chen wei
 * @LastEditTime: 2020-05-11 16:15:40
 -->
<template>
  <div class="login-box">
    <div class="title-box">
      <div class="title">{{ title }}</div>
    </div>
    <div class="content-box">
      <img class="logo" src="@/assets/img/join.png" />
      
      <div class="items">
        <div class="item" @click="goOrderList(0)">
          <van-icon :name='require("@/assets/img/activity.png")' class="icon" v-if="shengNum > 0" :badge="shengNum > 99 ? '99+' : shengNum"></van-icon>
          <van-icon :name='require("@/assets/img/activity.png")' class="icon" v-else></van-icon>
          <div class="txt">初审核列表</div>
        </div>
        <div class="item van-hairline--left" @click="goOrderList(1)">
          <van-icon :name='require("@/assets/img/message.png")' class="icon" v-if="pingNum > 0" :badge="pingNum > 99 ? '99+' : pingNum"></van-icon>
          <van-icon :name='require("@/assets/img/message.png")' class="icon" v-else></van-icon>
          <div class="txt">评价审核列表</div>
        </div>
        <div class="item van-hairline--left" @click="goCommissionExpenses">
          <van-icon :name='require("@/assets/img/dynamic.png")' class="icon" ></van-icon>
          <div class="txt">佣金支出</div>
        </div>
      </div>
    </div>
    <div class="btns">
      <a href="#" @click="logout">退出登录</a>
    </div>
  </div>
</template>
<script>
import { com } from '@/assets/js/common'
export default {
  data() {
    return {
      title: '',
      shengNum: 1, //初审核数量
      pingNum: 100, //评价审核数量
      sessionid: '',
    }
  },
  created() {
    this.sessionid = localStorage.getItem('token');
    console.log(this.sessionid);
    this.getData()
  },
  mounted () { // 这里是页面加载完成后
    
  },
  methods: {
    getData() {
       com.showLoading()
       this.$axios({
         method: 'post',
         url: '/appapi/shop/index',
         data: {
             sessionid:this.sessionid
         }
       }).then(res => { // 正常接口返回
            console.log(res);
            com.closeLoading()
            if(res.data.error_code == 0){
                this.title = res.data.data.shop_name;
                this.shengNum = res.data.data.num1;
                this.pingNum = res.data.data.num2;
            }else if(res.data.error_code == 1){
                this.$toast(res.data.error_msg);
            }else if(res.data.error_code == 1001){
                //跳转登录界面
                location.href = "login.html"
            }
       }).catch(e => { // 错误信息
         //this.$toast("接口请求失败")
          com.closeLoading()
          console.log(e)
       })
    },
    goOrderList(type) {
      location.href = "auditList.html?entryType=" + type
    },
    // 去佣金支出
    goCommissionExpenses() {
      location.href = "commissionExpenses.html"
    },
    // 退出登录
    logout() {
         this.$axios({
               method: 'post',
               url: '/appapi/shop/loginOut',
               data: {
               sessionid:this.sessionid
           }
         }).then(res => {
              if(res.data.error_code == 0){
                  location.href = "login.html"
              }else if(res.data.error_code == 1){
                  this.$toast(res.data.error_msg);
              }
         }).catch(e => {
            console.log(e)
         })
    }
  }
}
</script>
<style lang="less" scoped>
.login-box {
  height: 100%;
  background: #fff;
  font-family: PingFangSC-Medium, PingFang SC;
  .title-box {
    height: 68px;
    opacity: 0.8;
    .title {
      font-size: 16px;
      font-weight: 500;
      color: #333;
      line-height: 25px;
      text-align: center;
      padding-top: 10px;
        /* 只显示1行，其他隐藏为… */
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical
    }
  }
  .content-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    .logo{
      width: 157px;
      height: 157px;
      margin-bottom: 20px;
    }
    .items{
      display: flex;
      width: 100%;
      height: 93px;
      align-items: center;
      .item{
        height: 100%;
        flex: 1;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        &:active{
          background: #f5f5f5;
          border-radius: 8px;
        }
        .icon{
          font-size: 34px; 
          .van-info{
            right: -11px;
          }
        }
        .txt{
          margin-top: 14px;
          font-size:14px;
          font-weight:400;
          color:rgba(51,51,51,1);
          line-height:20px;
        }
      }
    }
  }
  .btns {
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
    a {
      font-size: 14px;
      font-weight: 400;
      color: rgba(155, 155, 155, 1);
      line-height: 22px;
      text-decoration: underline;
    }
  }
}
</style>