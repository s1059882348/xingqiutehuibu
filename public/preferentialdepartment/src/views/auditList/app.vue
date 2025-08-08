<!--
 * @Description: 
 * @Version: 1.0.3
 * @Autor: chen wei
 * @Date: 2020-05-11 09:00:03
 * @LastEditors: chen wei
 * @LastEditTime: 2020-05-11 17:20:10
 -->
<template>
  <div class="login-box">
    <van-nav-bar class="header"
      :title="entryType ? '评价审核列表':'初审核列表'"
      left-arrow
      @click-left="onClickLeft" />
    <div class="btns">
      <van-button @click="getData(currentType = i)"
        round
        class="btn"
        :class="i == currentType? 'cur': ''"
        v-for="(el, i) in btnArr"
        :key="i">{{el}}</van-button>
    </div>

    <div class="content-box">
      <div class="item van-hairline--bottom"
        v-for="(item, i) in listArr"
        :key="i">
        <van-image class="img"
          fit="cover"
          width="40px"
          height="40px"
          :src="item.avatar" />
        <div class="left">
          <div class="user-name">用户名：{{item.third_name}}</div>
          <div class="time">下单时间：{{ item.time }}</div>
        </div>
        <van-button round
          class="lookDetail" @click="goDeatail(item)">查看</van-button>
      </div>
    </div>

  </div>
</template>
<script>
import { com } from '@/assets/js/common'
export default {
  data() {
    return {
      sessionid: '',
      listArr:[],
      entryType: 0, // 0是初审核列表，1是评价审核列表
      currentType: 0,
      btnArr: ['待审核', '已审核', '已驳回']
    }
  },
  created() {
    this.sessionid = localStorage.getItem('token');
    let param = com.getArgs()
    this.entryType = param.entryType - 0
    this.getData(this.currentType)
  },
  mounted() {
    // 这里是页面加载完成后
  },
  methods: {
    onClickLeft() {
      window.history.back()
    },
    getData(currentType) {
       com.showLoading();
       this.$axios({
          method: 'post',
          url: '/appapi/shop/checkList',
          data: {
              sessionid:this.sessionid,
              type:this.entryType,
              currentType:currentType
          }
       }).then(res => {
             console.log(res);
             com.closeLoading();
             this.listArr = [];
             if(res.data.error_code == 0){
                 this.listArr = this.listArr.concat(res.data.list);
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
    goDeatail(item) {
      location.href = 'orderDetail.html?entryType='+ this.entryType+"&orderId="+item.order_id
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
  .btns{
    height: 60px;
    display: flex;
    padding: 12px;
    box-sizing: border-box;
    justify-content: space-between;
    background: #fff;
    .btn{
      width: 109px;
      height: 34px;
      background:rgba(245,245,245,1);
      border-radius: 20px;
      font-size: 14px;
      font-weight:500;
      color:#333;
      &.cur{
        background:rgba(22,119,255,1);
        color:rgba(255,255,255,1);
      }
    }
  }
  .content-box {
    flex: 1;
    overflow: hidden;
    overflow-y: auto;
    box-sizing: border-box;
    .item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 22px 12px;
      background: #fff;
      .img{
        border-radius: 4px;
        overflow: hidden;
        /deep/ .van-image__error,/deep/ .van-image__loading{
          background: #D8D8D8;
        }
      }
      .left {
        margin-left: 12px;
        flex: 1;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        .user-name {
          font-size: 16px;
          font-weight: 400;
          color: rgba(51, 51, 51, 1);
          line-height: 24px;
        }
        .time {
          font-size: 14px;
          font-weight: 400;
          color: rgba(153, 153, 153, 1);
          line-height: 20px;
        }
      }
      .lookDetail {
        padding: 0;
        width: 68px;
        height: 28px;
        background:linear-gradient(90deg,rgba(255,134,0,1) 0%,rgba(255,80,1,1) 100%);
        border-radius:29px;
        font-size: 14px;
        font-weight:400;
        color:rgba(255,255,255,1);
      }
    }
  }
  .footer {
    height: 70px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: space-around;
    .time {
      font-size: 14px;
      font-weight: 400;
      color: rgba(51, 51, 51, 1);
    }
    .chouPrice,
    .totalPrice {
      font-size: 12px;
      font-weight: 500;
      color: rgba(74, 74, 74, 1);
      span {
        color: #ff5801;
        margin-left: 8px;
      }
    }
  }
}
</style>