<!--
 * @Description: 
 * @Version: 1.0.3
 * @Autor: chen wei
 * @Date: 2020-05-11 09:00:03
 * @LastEditors: chen wei
 * @LastEditTime: 2020-05-11 16:36:11
 -->
<template>
  <div class="content-box">
    <div class="title">实时交易情况</div>
    <div class="numbers-box">
      <div class="item">
        <div class="name">今日订单数</div>
        <div class="number">{{todayOrder}}</div>
      </div>
      <div class="item">
        <div class="name">今日新增会员数</div>
        <div class="number">{{todayAddVip}}</div>
      </div>
      <div class="item">
        <div class="name">今日平台扣点收入</div>
        <div class="number">{{todayMoneyIn}}<span>元</span></div>
      </div>
      <div class="item">
        <div class="name">今日支出分销佣金</div>
        <div class="number">{{todayMoneyOut}}<span>元</span></div>
      </div>
      <div class="item">
        <div class="name">今日付费会员收入</div>
        <div class="number">{{todayVipMoneyIn}}<span>元</span></div>
      </div>
      <div class="item">
        <div class="name">总计会员数</div>
        <div class="number">{{vipNumbers}}</div>
      </div>
      <div class="item">
        <div class="name">总计付费会员数</div>
        <div class="number">{{vipNumbersByMoney}}</div>
      </div>
      <div class="item">
        <div class="name">今日平台抽成</div>
        <div class="number">{{todayOut}}<span>元</span></div>
      </div>
    </div>
    <div class="title">各类目订单占比</div>
    <div class="grades" v-for="(item, i) in listArr" :key="i">
          <div class="grades-item">
            <van-circle  v-model="grade1" :speed="100" :rate="item.rate" :stroke-width="150" stroke-linecap="butt"  size="150px" color="#3BA1FF"  layer-color="#f0f2f5">
              <div class="msgBox">
                <div class="name">{{item.name}}</div>
                <div class="grade">{{ item.rate }}%</div>
              </div>
            </van-circle>
          </div>
    </div>
  </div>
</template>
<script>
import {com} from "@/assets/js/common";
export default {
  data() {
    return {
      todayOrder: "0",
      todayAddVip: "0",
      todayMoneyIn: "0",
      todayMoneyOut: "0",
      todayVipMoneyIn: "0",
      vipNumbers: "0",
      vipNumbersByMoney: "0",
      todayOut:"0",
      grade1: 0,
      grade2: 0,
      grade3: 0,
      grade4: 0,
      listArr:[],
    }
  },
  created() {
    this.getData()
  },
  methods: {
      getData() {
            com.showLoading()
            this.$axios({
                method: 'post',
                url: '/appapi/shop/home',
                data: {}
            }).then(res => {
                console.log(res);
                com.closeLoading()
                if(res.data.error_code == 0){
                  this.todayOrder = res.data.num1;
                  this.todayAddVip = res.data.num2;
                  this.todayMoneyIn = res.data.num3;
                  this.todayMoneyOut = res.data.num4;
                  this.todayVipMoneyIn = res.data.num5;
                  this.vipNumbers = res.data.num6;
                  this.vipNumbersByMoney = res.data.num7;
                  this.todayOut = res.data.num8;
                  this.listArr = res.data.list;
                }else if(res.data.error_code == 1){
                  this.$toast(res.data.error_msg);
                }
            }).catch(e => {
                console.log(e)
            })
      },
  }
}
</script>
<style lang="less" scoped>
.content-box {
  overflow:auto;
  height: 100%;
  background: #fff;
  font-family: PingFangSC-Medium,PingFang SC;
  font-size: 12px;
  padding: 10px 30px;
  .title{
    height: 40px;
    line-height: 40px;
    border-bottom: 0.5px solid #ccc;
    color: #333;
    font-size: 14px;
    font-weight: bold;
    padding-left: 15px;
  }
  .numbers-box{
    display: flex;
    flex-wrap: wrap;
    padding: 20px 15px;
    .item{
      margin-right: 90px;
      margin-bottom: 20px;
      .name{
        color: rgba(0, 0, 0, 0.42);
      }
      .number{
        font-size: 16px;
        font-weight: bold;
        margin-top: 10px;
        span{
          font-size: 12px;
        }
      }
    }
  }
  .grades{
    float:left;
    display: flex;
    padding: 20px 15px;
    .grades-item{
      margin-right: 70px;
      /deep/ .van-circle{
        display: flex;
        align-items: center;
        justify-content: center;

      }
      .msgBox{
        .name{
          font-size: 12px; 
          color: rgba(0, 0, 0, 0.42);
          margin-bottom: 10px;
        }
        .grade{
          font-size: 16px;
          font-weight: bold;
          color: #333;
        }
      }
    }
  }
  
}
</style>